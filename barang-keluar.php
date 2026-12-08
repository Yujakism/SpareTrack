
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

// Hanya admin yang boleh mengakses
// Hak akses Admin dan Guest Demo
if (!in_array(
    $_SESSION["role"] ?? "",
    ["admin", "demo"],
    true
)) {
    http_response_code(403);
    exit("Akses ditolak.");
}

// Mengamankan output HTML
function h($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

/*
 * Mengambil barang aktif yang mempunyai stok.
 * Barang dengan stok 0 tidak bisa dikeluarkan.
 */
$sqlProduk = "
    SELECT
        p.id,
        p.sku,
        p.name,
        p.unit,
        sb.quantity AS stok
    FROM products p

    INNER JOIN stock_balances sb
        ON p.id = sb.product_id

    WHERE p.is_active = 1
      AND sb.quantity > 0

    ORDER BY p.name ASC
";

$stmtProduk = $pdo->query($sqlProduk);

$daftarProduk = $stmtProduk->fetchAll(
    PDO::FETCH_ASSOC
);

/* =====================================
   PROSES TRANSAKSI BARANG KELUAR
   ===================================== */

// Membuat token CSRF
if (empty($_SESSION["csrf_barang_keluar"])) {
    $_SESSION["csrf_barang_keluar"] =
        bin2hex(random_bytes(32));
}

$errors = [];

$form = [
    "product_id" => "",
    "quantity" => "",
    "recipient" => "",
    "notes" => ""
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Ambil input sebagai teks, bukan array
    foreach ($form as $key => $value) {
        $input = $_POST[$key] ?? "";

        $form[$key] = is_string($input)
            ? trim($input)
            : "";
    }

    // 1. Validasi CSRF
    $token = $_POST["csrf_token"] ?? null;

    if (
        !is_string($token) ||
        !hash_equals(
            $_SESSION["csrf_barang_keluar"],
            $token
        )
    ) {
        $errors[] = "Token keamanan tidak valid.";
    }

    // 2. Validasi ID produk
    $productId = filter_var(
        $form["product_id"],
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($productId === false) {
        $errors[] = "Pilih barang yang valid.";
    }

    // 3. Validasi jumlah keluar
    $jumlah = filter_var(
        $form["quantity"],
        FILTER_VALIDATE_INT,
        ["options" => [
            "min_range" => 1,
            "max_range" => 1000000
        ]]
    );

    if ($jumlah === false) {
        $errors[] =
            "Jumlah keluar harus bilangan bulat 1 sampai 1.000.000.";
    }

    // 4. Validasi penerima
    if (
        $form["recipient"] === "" ||
        strlen($form["recipient"]) > 100
    ) {
        $errors[] =
            "Nama penerima wajib diisi, maksimal 100 byte.";
    }

    // 5. Validasi keperluan
    if (
        $form["notes"] === "" ||
        strlen($form["notes"]) > 500
    ) {
        $errors[] =
            "Keperluan wajib diisi, maksimal 500 byte.";
    }

    // 6. Petugas berasal dari session login
    $username = $_SESSION["username"] ?? null;

    // Alternatif jika session hanya menyimpan user_id
    if (!is_string($username) || trim($username) === "") {

        $userId = filter_var(
            $_SESSION["user_id"] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($userId !== false) {
            $stmtUser = $pdo->prepare("
                SELECT username
                FROM users
                WHERE id = :id
                LIMIT 1
            ");

            $stmtUser->execute(["id" => $userId]);

            $username = $stmtUser->fetchColumn();
        }
    }

    if (
        !is_string($username) ||
        trim($username) === "" ||
        strlen($username) > 50
    ) {
        $errors[] =
            "Identitas petugas tidak valid. Silakan login ulang.";
    }

    // 7. Jalankan transaksi jika validasi lolos
    if (empty($errors)) {

        try {

            // Ambil SKU langsung dari database
            $stmtBarang = $pdo->prepare("
                SELECT p.sku
                FROM products p
                INNER JOIN stock_balances sb
                    ON sb.product_id = p.id
                WHERE p.id = :id
                  AND p.is_active = 1
                  AND sb.quantity > 0
                LIMIT 1
            ");

            $stmtBarang->execute([
                "id" => $productId
            ]);

            $sku = $stmtBarang->fetchColumn();

            if (!$sku) {
                throw new DomainException(
                    "Barang tidak aktif, tidak ditemukan, " .
                    "atau stok sudah habis."
                );
            }

            // Kode transaksi dibuat oleh server
            $kodeTransaksi =
                "OUT-" .
                date("YmdHis") . "-" .
                strtoupper(bin2hex(random_bytes(8)));

            // Panggil Stored Procedure 6 parameter
            $stmtCall = $pdo->prepare("
                CALL proses_barang_keluar(
                    ?, ?, ?, ?, ?, ?
                )
            ");

            $stmtCall->bindValue(
                1, $kodeTransaksi, PDO::PARAM_STR
            );

            $stmtCall->bindValue(
                2, $sku, PDO::PARAM_STR
            );

            $stmtCall->bindValue(
                3, $jumlah, PDO::PARAM_INT
            );

            $stmtCall->bindValue(
                4, $username, PDO::PARAM_STR
            );

            $stmtCall->bindValue(
                5, $form["recipient"], PDO::PARAM_STR
            );

            $stmtCall->bindValue(
                6, $form["notes"], PDO::PARAM_STR
            );

            $stmtCall->execute();
            $stmtCall->closeCursor();

            // Hanya setelah transaksi berhasil
            unset($_SESSION["csrf_barang_keluar"]);

            $_SESSION["flash_success"] =
                "Transaksi barang keluar berhasil dicatat!";

            // Kembali ke dashboard
            header("Location: dashboard.php", true, 303);
            exit;

        } catch (DomainException $e) {

            $errors[] = $e->getMessage();

        } catch (PDOException $e) {

            error_log(
                "Barang keluar gagal: " . $e->getMessage()
            );

            // Hanya tampilkan pesan bisnis yang dikenal
            $pesanDatabase = $e->errorInfo[2] ?? "";

            $pesanDiizinkan = [
                "Jumlah harus lebih dari 0",
                "Penerima wajib diisi",
                "Keperluan wajib diisi",
                "Barang tidak ditemukan",
                "Stok tidak mencukupi",
                "Petugas tidak ditemukan",
                "Gagal mengurangi stok"
            ];

            if (
                ($e->errorInfo[0] ?? "") === "45000" &&
                in_array(
                    $pesanDatabase,
                    $pesanDiizinkan,
                    true
                )
            ) {
                $errors[] = $pesanDatabase;
            } else {
                $errors[] =
                    "Transaksi gagal diproses. " .
                    "Periksa data atau hubungi administrator.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Barang Keluar - SpareTrack</title>

    <link rel="stylesheet"href="assets/css/tambah-stok.css">
    <link rel="stylesheet" href="assets/css/background.css">
    <link rel="stylesheet"href="assets/css/barang-keluar.css">
</head>

<body>

<main class="stock-form-container">

    <a href="dashboard.php" class="back-link">
        ← Kembali ke Dashboard
    </a>

    <section class="stock-form-card">

        <h1>Transaksi Barang Keluar</h1>

        <p class="subtitle">
            Catat pengeluaran sparepart dari gudang.
        </p>

        <?php if (!empty($errors)): ?>

            <div class="error-box" role="alert">

                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>

            </div>

        <?php endif; ?>


        <!-- Proses simpan belum diaktifkan -->
        <form method="POST" action="barang-keluar.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= h($_SESSION["csrf_barang_keluar"]) ?>">


            <div class="form-group">
                <label for="product_id">
                    Pilih Barang
                </label>

                <select
                    name="product_id"
                    id="product_id"
                    required>
                    <option value="">
                        -- Pilih Sparepart --
                    </option>

     
                <?php foreach ($daftarProduk as $produk): ?>

                    <option
                        value="<?= (int) $produk["id"] ?>"
                        data-stock="<?= (int) $produk["stok"] ?>"
                        data-unit="<?= h($produk["unit"]) ?>"
                        <?= $form["product_id"] === (string) $produk["id"]
                            ? "selected"
                            : "" ?>
                    >
                        <?= h(
                            $produk["sku"] . " — " .
                            $produk["name"]
                        ) ?>
                    </option>

                <?php endforeach; ?>

                </select>
            </div>

            <div class="stock-available">
                <span>Stok Tersedia</span>

                <strong id="stokTersedia">
                    Pilih barang dahulu
                </strong>
            </div>

            
                <div class="form-group">
                    <label for="quantity">
                        Jumlah Barang Keluar
                    </label>

                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        min="1"
                        step="1"
                        placeholder="Contoh: 10"
                        value="<?= h($form["quantity"]) ?>"
                        disabled
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="recipient">
                        Nama Penerima
                    </label>

                    <input
                        type="text"
                        name="recipient"
                        id="recipient"
                        maxlength="100"
                        placeholder="Contoh: Tim Maintenance"
                        value="<?= h($form["recipient"]) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="notes">
                        Keperluan Barang
                    </label>

                    <textarea
                        name="notes"
                        id="notes"
                        rows="3"
                        maxlength="500"
                        placeholder="Contoh: Perbaikan mesin produksi"
                        required
                    ><?= h($form["notes"]) ?></textarea>
                </div>

            <div class="stock-remaining">
                <span>Perkiraan Sisa Stok</span>

                <strong id="sisaStok">
                    -
                </strong>
            </div>

            <p class="hint">
                Pengeluaran barang wajib dicatat
                sebagai transaksi gudang.
            </p>

            <div class="form-actions">

                <a href="dashboard.php" class="btn-cancel">
                    Batal
                </a>

                <button
                    type="submit"
                    class="btn-submit"
                >
                    Simpan Barang Keluar
                </button>

            </div>

            <p class="development-note">
                Penyimpanan transaksi akan diaktifkan
                pada tahap berikutnya.
            </p>

        </form>

    </section>

</main>

<script src="assets/js/barang-keluar.js"></script>

</body>
</html>
