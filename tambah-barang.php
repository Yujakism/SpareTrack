
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

// Hanya admin boleh menambahkan barang
// Hak akses Admin dan Guest Demo
if (!in_array(
    $_SESSION["role"] ?? "",
    ["admin", "demo"],
    true
)) {
    http_response_code(403);
    exit("Akses ditolak.");
}

// Ambil pilihan kategori dan supplier
$categories = $pdo->query(
    "SELECT id, name FROM categories ORDER BY name"
)->fetchAll();

$suppliers = $pdo->query(
    "SELECT id, name FROM suppliers
     WHERE is_active = 1 ORDER BY name"
)->fetchAll();

// Token keamanan form
if (empty($_SESSION["csrf_tambah_barang"])) {
    $_SESSION["csrf_tambah_barang"] =
        bin2hex(random_bytes(32));
}

function h($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

$data = [
    "sku" => "",
    "name" => "",
    "category_id" => "",
    "supplier_id" => "",
    "unit" => "pcs",
    "minimum_stock" => "0",
    "purchase_price" => "",
    "rack_location" => "",
    "description" => ""
];

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    foreach ($data as $key => $value) {
        $data[$key] = trim((string) ($_POST[$key] ?? ""));
    }

    $data["sku"] = strtoupper($data["sku"]);

    // Validasi keamanan form
    if (!hash_equals(
        $_SESSION["csrf_tambah_barang"],
        (string) ($_POST["csrf_token"] ?? "")
    )) {
        $errors[] = "Token keamanan tidak valid.";
    }

    // Validasi SKU
    if (!preg_match(
        "/^[A-Z0-9-]{3,50}$/",
        $data["sku"]
    )) {
        $errors[] = "SKU harus 3-50 karakter, huruf, angka atau tanda hubung.";
    }

    if ($data["name"] === "" ||
        strlen($data["name"]) > 150) {
        $errors[] = "Nama barang wajib diisi, maksimal 150 byte.";
    }

    // Validasi kategori
    $categoryIds = array_map(
        "intval",
        array_column($categories, "id")
    );

    if (!in_array(
        (int) $data["category_id"],
        $categoryIds,
        true
    )) {
        $errors[] = "Kategori tidak valid.";
    }

    // Validasi supplier
    $supplierIds = array_map(
        "intval",
        array_column($suppliers, "id")
    );

    if (
        $data["supplier_id"] !== "" &&
        !in_array(
            (int) $data["supplier_id"],
            $supplierIds,
            true
        )
    ) {
        $errors[] = "Supplier tidak valid.";
    }

    $units = ["pcs", "box", "set", "roll", "unit"];

    if (!in_array($data["unit"], $units, true)) {
        $errors[] = "Satuan tidak valid.";
    }

    // Validasi jumlah minimum
    $minimum = filter_var(
        $data["minimum_stock"],
        FILTER_VALIDATE_INT,
        ["options" => [
            "min_range" => 0,
            "max_range" => 4294967295
        ]]
    );

    if ($minimum === false) {
        $errors[] = "Stok minimum harus bilangan bulat positif atau nol.";
    }

    // Harga maksimal 13 digit sebelum desimal
    if (
        $data["purchase_price"] !== "" &&
        !preg_match(
            "/^\d{1,13}(\.\d{1,2})?$/",
            $data["purchase_price"]
        )
    ) {
        $errors[] = "Format harga tidak valid.";
    }

    if (strlen($data["rack_location"]) > 100) {
        $errors[] = "Lokasi rak terlalu panjang.";
    }

    // Simpan jika validasi berhasil
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $sql = "
                INSERT INTO products (
                    sku, name, category_id,
                    supplier_id, unit,
                    minimum_stock, purchase_price,
                    rack_location, description
                )
                VALUES (
                    :sku, :name, :category_id,
                    :supplier_id, :unit,
                    :minimum_stock, :purchase_price,
                    :rack_location, :description
                )
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                "sku" => $data["sku"],
                "name" => $data["name"],
                "category_id" => (int) $data["category_id"],
                "supplier_id" =>
                    $data["supplier_id"] === ""
                        ? null
                        : (int) $data["supplier_id"],
                "unit" => $data["unit"],
                "minimum_stock" => $minimum,
                "purchase_price" =>
                    $data["purchase_price"] === ""
                        ? null
                        : $data["purchase_price"],
                "rack_location" => $data["rack_location"],
                "description" => $data["description"]
            ]);

            $productId = (int) $pdo->lastInsertId();

            // Barang baru memiliki saldo awal 0
            $stmtStok = $pdo->prepare(
                "INSERT INTO stock_balances
                 (product_id, quantity)
                 VALUES (:product_id, 0)"
            );

            $stmtStok->execute([
                "product_id" => $productId
            ]);

            $pdo->commit();

            unset($_SESSION["csrf_tambah_barang"]);

            header("Location: dashboard.php");
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            if ($e->getCode() === "23000") {
                $errors[] = "SKU sudah digunakan atau data relasi tidak valid.";
            } else {
                $errors[] = "Gagal menyimpan barang.";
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

    <title>Tambah Barang - SpareTrack</title>

    <link rel="stylesheet"href="assets/css/tambah-barang.css">
    <link rel="stylesheet" href="assets/css/background.css">
</head>
<body>

<main class="form-container">

    <a href="dashboard.php" class="back-link">
        ← Kembali ke Dashboard
    </a>

    <div class="form-card">

        <h1>Tambah Barang Baru</h1>
        <p class="subtitle">
            Daftarkan sparepart baru ke gudang.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach ($errors as $error): ?>
                    <p><?= h($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="tambah-barang.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= h($_SESSION["csrf_tambah_barang"]) ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Kode Barang (SKU)</label>
                    <input type="text" name="sku"
                           maxlength="50"
                           value="<?= h($data["sku"]) ?>"
                           placeholder="SPR" required>
                </div>

                <div class="form-group">
                    <label>Nama Barang</label>
                    <input type="text" name="name"
                           maxlength="150"
                           value="<?= h($data["name"]) ?>"
                           placeholder="Filter Solar" required>
                </div>

                <div class="form-group">
                    <label>Kategori</label>
                    <select name="category_id" required>
                        <option value="">Pilih Kategori</option>

                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category["id"] ?>"
                                <?= (string)$data["category_id"] ===
                                    (string)$category["id"] ? "selected" : "" ?>>
                                <?= h($category["name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Supplier</label>
                    <select name="supplier_id">
                        <option value="">Tanpa Supplier</option>

                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?= (int) $supplier["id"] ?>"
                                <?= (string)$data["supplier_id"] ===
                                    (string)$supplier["id"] ? "selected" : "" ?>>
                                <?= h($supplier["name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Satuan</label>
                    <select name="unit">
                        <?php foreach (["pcs", "box", "set", "roll", "unit"] as $unit): ?>
                            <option value="<?= h($unit) ?>"
                                <?= $data["unit"] === $unit ? "selected" : "" ?>>
                                <?= h($unit) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Stok Minimum</label>
                    <input type="number" name="minimum_stock"
                           min="0" step="1"
                           value="<?= h($data["minimum_stock"]) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Harga Beli (Rp)</label>
                    <input type="number" name="purchase_price"
                           min="0" step="0.01"
                           value="<?= h($data["purchase_price"]) ?>"
                           placeholder="18000">
                </div>

                <div class="form-group">
                    <label>Lokasi Rak</label>
                    <input type="text" name="rack_location"
                           maxlength="100"
                           value="<?= h($data["rack_location"]) ?>"
                           placeholder="B-05">
                </div>

            </div>

            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="description" rows="3"
                          placeholder="Keterangan sparepart"><?= h($data["description"]) ?></textarea>
            </div>

            <p class="stock-note">
                Stok awal barang baru otomatis 0.
                Gunakan transaksi Barang Masuk untuk menambah stok.
            </p>

            <div class="form-actions">
                <a href="dashboard.php" class="btn-cancel">
                    Batal
                </a>

                <button type="submit" class="btn-save">
                    Simpan Barang
                </button>
            </div>

        </form>

    </div>

</main>

</body>
</html>
