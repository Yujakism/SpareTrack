
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

/*
 * Hanya admin boleh menambah stok.
 * Sesuaikan nama session jika login.php kamu berbeda.
 */
// Hak akses Admin dan Guest Demo
if (!in_array(
    $_SESSION["role"] ?? "",
    ["admin", "demo"],
    true
)) {
    http_response_code(403);
    exit("Akses ditolak.");
}

// Amankan output HTML
function h($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Token CSRF untuk melindungi form
if (empty($_SESSION["csrf_tambah_stok"])) {
    $_SESSION["csrf_tambah_stok"] =
        bin2hex(random_bytes(32));
}

$errors = [];

$selectedId = is_string($_POST["product_id"] ?? null)
    ? trim($_POST["product_id"]) : "";

$jumlahInput = is_string($_POST["quantity"] ?? null)
    ? trim($_POST["quantity"]) : "";

$catatan = is_string($_POST["notes"] ?? null)
    ? trim($_POST["notes"]) : "";

/*
 * Hanya barang aktif yang memiliki saldo
 * yang ditampilkan pada dropdown.
 */
$sqlProduk = "
    SELECT
        p.id,
        p.sku,
        p.name,
        p.unit,
        sb.quantity
    FROM products p
    INNER JOIN stock_balances sb
        ON sb.product_id = p.id
    WHERE p.is_active = 1
    ORDER BY p.name ASC
";

$daftarProduk = $pdo->query($sqlProduk)
    ->fetchAll(PDO::FETCH_ASSOC);

/* =====================================
   PROSES TAMBAH STOK
   ===================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. Validasi CSRF
    $token = $_POST["csrf_token"] ?? null;

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_tambah_stok"], $token)
    ) {
        $errors[] = "Permintaan tidak valid. Muat ulang formulir.";
    }

    // 2. Validasi ID produk
    $productId = filter_var(
        $selectedId,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($productId === false) {
        $errors[] = "Pilih barang yang valid.";
    }

    // 3. Validasi jumlah masuk
    $jumlah = filter_var(
        $jumlahInput,
        FILTER_VALIDATE_INT,
        ["options" => [
            "min_range" => 1,
            "max_range" => 1000000
        ]]
    );

    if ($jumlah === false) {
        $errors[] =
            "Jumlah harus bilangan bulat 1 sampai 1.000.000.";
    }

    if (strlen($catatan) > 500) {
        $errors[] = "Catatan maksimal 500 byte.";
    }

    /*
     * 4. Identitas petugas harus berasal
     * dari SESSION, bukan input pengguna.
     */
    $userId = filter_var(
        $_SESSION["user_id"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    // Alternatif jika login menyimpan username
    if (
        !$userId &&
        is_string($_SESSION["username"] ?? null)
    ) {
        $stmtUser = $pdo->prepare(
            "SELECT id FROM users
             WHERE username = :username
             LIMIT 1"
        );

        $stmtUser->execute([
            "username" => $_SESSION["username"]
        ]);

        $userId = (int) $stmtUser->fetchColumn();
    }

    if (!$userId) {
        $errors[] =
            "Sesi petugas tidak valid. Silakan periksa login.";
    }

    /*
     * 5. Simpan transaksi jika
     * semua validasi berhasil
     */
    if (empty($errors)) {

        try {
            $pdo->beginTransaction();

            /*
             * Periksa barang di database lagi.
             * FOR UPDATE mengunci baris sampai
             * transaksi selesai.
             */
            $sqlCek = "
                SELECT
                    p.id,
                    p.sku,
                    p.name,
                    p.supplier_id,
                    COALESCE(p.purchase_price, 0) AS harga,
                    sb.quantity AS stok

                FROM products p

                INNER JOIN stock_balances sb
                    ON sb.product_id = p.id

                WHERE p.id = :product_id
                  AND p.is_active = 1

                FOR UPDATE
            ";

            $stmtCek = $pdo->prepare($sqlCek);

            $stmtCek->execute([
                "product_id" => $productId
            ]);

            $produk = $stmtCek->fetch(PDO::FETCH_ASSOC);

            if (!$produk) {
                throw new DomainException(
                    "Barang tidak ditemukan, tidak aktif, " .
                    "atau belum memiliki saldo stok."
                );
            }

            // Cegah saldo melebihi batas INT UNSIGNED
            if ((int) $produk["stok"] > 4294967295 - $jumlah) {
                throw new DomainException(
                    "Jumlah melebihi batas penyimpanan stok."
                );
            }

            /*
             * 6. Buat kode transaksi di SERVER.
             * Pengguna tidak bisa menentukan sendiri.
             */
            $kode = "IN-" .
                date("YmdHis") . "-" .
                strtoupper(bin2hex(random_bytes(5)));

            /*
             * 7. Simpan header transaksi
             */
            $sqlHeader = "
                INSERT INTO stock_transactions (
                    transaction_code,
                    type,
                    user_id,
                    supplier_id,
                    notes
                )
                VALUES (
                    :kode,
                    'IN',
                    :user_id,
                    :supplier_id,
                    :notes
                )
            ";

            $stmtHeader = $pdo->prepare($sqlHeader);

            $stmtHeader->execute([
                "kode" => $kode,
                "user_id" => $userId,
                "supplier_id" => $produk["supplier_id"],
                "notes" => $catatan === "" ? null : $catatan
            ]);

            $transaksiId = (int) $pdo->lastInsertId();

            /*
             * 8. Simpan detail transaksi
             */
            $sqlItem = "
                INSERT INTO stock_transaction_items (
                    transaction_id,
                    product_id,
                    quantity,
                    unit_price
                )
                VALUES (
                    :transaksi_id,
                    :product_id,
                    :jumlah,
                    :harga
                )
            ";

            $stmtItem = $pdo->prepare($sqlItem);

            $stmtItem->execute([
                "transaksi_id" => $transaksiId,
                "product_id" => $productId,
                "jumlah" => $jumlah,
                "harga" => $produk["harga"]
            ]);

            /*
             * 9. Tambahkan stok aktual
             */
            $sqlSaldo = "
                UPDATE stock_balances
                SET quantity = quantity + :jumlah
                WHERE product_id = :product_id
            ";

            $stmtSaldo = $pdo->prepare($sqlSaldo);

            $stmtSaldo->execute([
                "jumlah" => $jumlah,
                "product_id" => $productId
            ]);

            if ($stmtSaldo->rowCount() !== 1) {
                throw new DomainException(
                    "Saldo stok gagal diperbarui."
                );
            }

            /*
             * 10. Semua proses berhasil
             */
            $pdo->commit();

            unset($_SESSION["csrf_tambah_stok"]);

            header("Location: dashboard.php");
            exit;

        } catch (DomainException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e->getMessage();

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("Tambah stok gagal: " . $e->getMessage());

            $errors[] =
                "Gagal menyimpan transaksi. " .
                "Periksa log PHP jika masalah berulang.";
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

    <title>Tambah Stok - SpareTrack</title>

    <link rel="stylesheet"href="assets/css/tambah-stok.css">
    <link rel="stylesheet" href="assets/css/background.css">
</head>

<body>

<main class="stock-form-container">

    <a href="dashboard.php" class="back-link">
        ← Kembali ke Dashboard
    </a>

    <section class="stock-form-card">

        <h1>Tambah Stok</h1>

        <p class="subtitle">
            Catat penerimaan stok untuk barang yang sudah terdaftar.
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

        <form method="POST" action="tambah-stok.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION["csrf_tambah_stok"]) ?>"
            >

            <div class="form-group">
                <label for="product_id">
                    Pilih Barang
                </label>

                <select
                    name="product_id"
                    id="product_id"
                    required
                >
                    <option value="">
                        -- Pilih Sparepart --
                    </option>

                    <?php foreach ($daftarProduk as $p): ?>

                        <option
                            value="<?= (int) $p["id"] ?>"
                            <?= $selectedId === (string) $p["id"]
                                ? "selected" : "" ?>
                        >
                            <?= h(
                                $p["sku"] . " — " .
                                $p["name"] .
                                " (Stok: " . $p["quantity"] .
                                " " . $p["unit"] . ")"
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label for="quantity">
                    Jumlah Stok Masuk
                </label>

                <input
                    type="number"
                    id="quantity"
                    name="quantity"
                    min="1"
                    max="1000000"
                    step="1"
                    value="<?= h($jumlahInput) ?>"
                    placeholder="Contoh: 20"
                    required
                >
            </div>

            <div class="form-group">
                <label for="notes">
                    Catatan Transaksi
                </label>

                <textarea
                    id="notes"
                    name="notes"
                    maxlength="500"
                    rows="3"
                    placeholder="Contoh: Penerimaan barang dari supplier"
                ><?= h($catatan) ?></textarea>
            </div>

            <p class="hint">
                Hanya barang yang sudah terdaftar yang dapat
                menerima stok tambahan.
            </p>

            <div class="form-actions">

                <a href="dashboard.php" class="btn-cancel">
                    Batal
                </a>

                <button type="submit" class="btn-submit">
                    Simpan Barang Masuk
                </button>

            </div>

        </form>

    </section>

</main>

</body>
</html>
