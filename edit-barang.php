
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

// Hak akses edit barang
if (!in_array(
    $_SESSION["role"] ?? "",
    ["admin", "demo"],
    true
)) {
    http_response_code(403);
    exit("Akses ditolak.");
}

function h($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        "UTF-8"
    );
}

// Validasi ID dari URL
$id = filter_var(
    $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$id) {
    http_response_code(400);
    exit("ID barang tidak valid.");
}

// Ambil barang berdasarkan ID
$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.sku,
        p.name,
        p.category_id,
        p.supplier_id,
        p.unit,
        p.minimum_stock,
        p.rack_location,
        p.description,
        sb.quantity AS stok
    FROM products p
    LEFT JOIN stock_balances sb
        ON sb.product_id = p.id
    WHERE p.id = :id
      AND p.is_active = 1
");

$stmt->execute(["id" => $id]);
$barang = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$barang) {
    http_response_code(404);
    exit("Barang tidak ditemukan.");
}

// Pilihan kategori dan supplier dari database
$categories = $pdo->query("
    SELECT id, name
    FROM categories
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

$suppliers = $pdo->query("
    SELECT id, name
    FROM suppliers
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

// CSRF
if (empty($_SESSION["csrf_edit_barang"])) {
    $_SESSION["csrf_edit_barang"] =
        bin2hex(random_bytes(32));
}

$errors = [];

// Hanya enam field yang boleh diedit
$fields = [
    "name",
    "category_id",
    "supplier_id",
    "minimum_stock",
    "rack_location",
    "description"
];

$data = [];

foreach ($fields as $field) {
    $data[$field] = (string) ($barang[$field] ?? "");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Periksa format semua field
    foreach ($fields as $field) {
        if (!isset($_POST[$field]) ||
            !is_string($_POST[$field])) {
            $errors[] = "Format formulir tidak valid.";
            break;
        }

        $data[$field] = trim($_POST[$field]);
    }

    // Validasi token keamanan
    $token = $_POST["csrf_token"] ?? null;

    if (!is_string($token) ||
        !hash_equals(
            $_SESSION["csrf_edit_barang"],
            $token
        )) {
        $errors[] = "Token keamanan tidak valid.";
    }

    // Validasi nama
    if (
        $data["name"] === "" ||
        strlen($data["name"]) > 150
    ) {
        $errors[] = "Nama barang wajib diisi, maksimal 150 byte.";
    }

    // Validasi kategori
    $categoryIds = array_map(
        "intval",
        array_column($categories, "id")
    );

    $categoryId = filter_var(
        $data["category_id"],
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if (
        $categoryId === false ||
        !in_array($categoryId, $categoryIds, true)
    ) {
        $errors[] = "Kategori tidak valid.";
    }

    // Validasi supplier
    $supplierId = null;

    if ($data["supplier_id"] !== "") {
        $supplierId = filter_var(
            $data["supplier_id"],
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        $supplierIds = array_map(
            "intval",
            array_column($suppliers, "id")
        );

        if (
            $supplierId === false ||
            !in_array($supplierId, $supplierIds, true)
        ) {
            $errors[] = "Supplier tidak valid.";
        }
    }

    // Validasi stok minimum, bukan stok aktual
    $minimum = filter_var(
        $data["minimum_stock"],
        FILTER_VALIDATE_INT,
        ["options" => [
            "min_range" => 0,
            "max_range" => 4294967295
        ]]
    );

    if ($minimum === false) {
        $errors[] = "Stok minimum tidak valid.";
    }

    if (strlen($data["rack_location"]) > 100) {
        $errors[] = "Lokasi rak maksimal 100 byte.";
    }

    if (strlen($data["description"]) > 2000) {
        $errors[] = "Deskripsi terlalu panjang.";
    }

    // Identitas pengedit diambil dari session
    $actorId = filter_var(
        $_SESSION["user_id"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    // Fallback jika login menyimpan username
    if (
        !$actorId &&
        is_string($_SESSION["username"] ?? null)
    ) {
        $stmtUser = $pdo->prepare("
            SELECT id
            FROM users
            WHERE username = :username
            LIMIT 1
        ");

        $stmtUser->execute([
            "username" => $_SESSION["username"]
        ]);

        $actorId = (int) $stmtUser->fetchColumn();
    }

    if (!$actorId) {
        $errors[] = "Identitas pengguna tidak ditemukan.";
    }

    if (empty($errors)) {

        try {
            $pdo->beginTransaction();

            // Ambil data terbaru dan kunci baris
            $stmtOld = $pdo->prepare("
                SELECT
                    name,
                    category_id,
                    supplier_id,
                    minimum_stock,
                    rack_location,
                    description
                FROM products
                WHERE id = :id
                  AND is_active = 1
                FOR UPDATE
            ");

            $stmtOld->execute(["id" => $id]);

            $old = $stmtOld->fetch(PDO::FETCH_ASSOC);

            if (!$old) {
                throw new RuntimeException(
                    "Barang tidak tersedia."
                );
            }

            // Data sebelum pengeditan
            $before = [
                "name" => (string) $old["name"],
                "category_id" => (int) $old["category_id"],
                "supplier_id" => $old["supplier_id"] === null
                    ? null
                    : (int) $old["supplier_id"],
                "minimum_stock" => (int) $old["minimum_stock"],
                "rack_location" => (string) ($old["rack_location"] ?? ""),
                "description" => (string) ($old["description"] ?? "")
            ];

            // Data sesudah pengeditan
            $after = [
                "name" => $data["name"],
                "category_id" => $categoryId,
                "supplier_id" => $supplierId,
                "minimum_stock" => $minimum,
                "rack_location" => $data["rack_location"],
                "description" => $data["description"]
            ];

            // Hanya simpan jika memang ada perubahan
            if ($before !== $after) {

                $stmtUpdate = $pdo->prepare("
                    UPDATE products
                    SET
                        name = :name,
                        category_id = :category_id,
                        supplier_id = :supplier_id,
                        minimum_stock = :minimum_stock,
                        rack_location = :rack_location,
                        description = :description
                    WHERE id = :id
                      AND is_active = 1
                ");

                $stmtUpdate->execute([
                    "name" => $after["name"],
                    "category_id" => $after["category_id"],
                    "supplier_id" => $after["supplier_id"],
                    "minimum_stock" => $after["minimum_stock"],
                    "rack_location" => $after["rack_location"],
                    "description" => $after["description"],
                    "id" => $id
                ]);

                // Catat riwayat edit
                $stmtLog = $pdo->prepare("
                    INSERT INTO product_edit_logs (
                        product_id,
                        edited_by,
                        old_values,
                        new_values
                    )
                    VALUES (
                        :product_id,
                        :edited_by,
                        :old_values,
                        :new_values
                    )
                ");

                $stmtLog->execute([
                    "product_id" => $id,
                    "edited_by" => $actorId,
                    "old_values" => json_encode(
                        $before,
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    ),
                    "new_values" => json_encode(
                        $after,
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    )
                ]);
            }

          
                $pdo->commit();

                unset($_SESSION["csrf_edit_barang"]);

                // Notifikasi berdasarkan hasil pengeditan
                if ($before !== $after) {
                $_SESSION["flash_success"] =
                    "Data barang berhasil diperbarui!";
                    } else {
                $_SESSION["flash_success"] =
                "Tidak ada perubahan pada data barang.";
                }

                // Kembali ke dashboard
                header("Location: dashboard.php");
                exit;


        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                "Edit barang gagal: " . $e->getMessage()
            );

            $errors[] =
                "Gagal menyimpan perubahan. Periksa log PHP.";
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

    <title>Edit Barang - SpareTrack</title>

    <link rel="stylesheet"href="assets/css/tambah-barang.css">
    <link rel="stylesheet"href="assets/css/edit-barang.css">
    <link rel="stylesheet" href="assets/css/background.css">
</head>
<body>

<main class="form-container">

    <a href="dashboard.php" class="back-link">
        ← Kembali ke Dashboard
    </a>

    <section class="form-card">

        <h1>Edit Barang</h1>

        <p class="subtitle">
            Perbarui informasi sparepart tanpa
            mengubah jumlah stok.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach ($errors as $error): ?>
                    <p><?= h($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="readonly-info">
            <p>
                <strong>Kode Barang:</strong>
                <?= h($barang["sku"]) ?>
            </p>
            <p>
                <strong>Stok Aktual:</strong>
                <?= $barang["stok"] === null
                    ? "Belum dicatat"
                    : number_format(
                        (int) $barang["stok"],
                        0,
                        ",",
                        "."
                    ) . " " . h($barang["unit"]) ?>
            </p>
            <p class="readonly-note">
                Kode barang dan stok aktual
                tidak dapat diubah di halaman ini.
            </p>
        </div>

        <form
            method="POST"
            action="edit-barang.php?id=<?= (int) $id ?>"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION["csrf_edit_barang"]) ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="name">Nama Barang</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="150"
                        value="<?= h($data["name"]) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category_id">Kategori</label>

                    <select
                        id="category_id"
                        name="category_id"
                        required
                    >
                        <?php foreach ($categories as $c): ?>
                            <option
                                value="<?= (int) $c["id"] ?>"
                                <?= (string) $data["category_id"] ===
                                    (string) $c["id"]
                                    ? "selected" : "" ?>
                            >
                                <?= h($c["name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="supplier_id">Supplier</label>

                    <select
                        id="supplier_id"
                        name="supplier_id"
                    >
                        <option value="">
                            Tanpa Supplier
                        </option>

                        <?php foreach ($suppliers as $s): ?>
                            <option
                                value="<?= (int) $s["id"] ?>"
                                <?= (string) $data["supplier_id"] ===
                                    (string) $s["id"]
                                    ? "selected" : "" ?>
                            >
                                <?= h($s["name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="minimum_stock">
                        Stok Minimum
                    </label>

                    <input
                        type="number"
                        id="minimum_stock"
                        name="minimum_stock"
                        min="0"
                        step="1"
                        value="<?= h($data["minimum_stock"]) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="rack_location">
                        Lokasi Rak
                    </label>

                    <input
                        type="text"
                        id="rack_location"
                        name="rack_location"
                        maxlength="100"
                        value="<?= h($data["rack_location"]) ?>"
                    >
                </div>

            </div>

            <div class="form-group">
                <label for="description">
                    Deskripsi
                </label>

                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="2000"
                ><?= h($data["description"]) ?></textarea>
            </div>

            <div class="form-actions">
                <a href="dashboard.php"
                   class="btn-cancel">
                    Batal
                </a>

                <button type="submit" class="btn-save">
                    Simpan Perubahan
                </button>
            </div>

        </form>

    </section>

</main>
</body>
</html>
