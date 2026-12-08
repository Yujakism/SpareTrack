
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

// Wajib melalui POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Metode tidak diizinkan.");
}

// Hak akses hapus barang
if (!in_array(
    $_SESSION["role"] ?? "",
    ["admin", "demo"],
    true
)) {
    http_response_code(403);
    exit("Akses ditolak.");
}
// Validasi token CSRF
$token = $_POST["csrf_token"] ?? null;

if (
    !is_string($token) ||
    empty($_SESSION["csrf_hapus_barang"]) ||
    !hash_equals($_SESSION["csrf_hapus_barang"], $token)
) {
    http_response_code(403);
    exit("Token keamanan tidak valid.");
}

// Validasi ID produk
$idInput = $_POST["product_id"] ?? null;

$id = is_string($idInput)
    ? filter_var(
        $idInput,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    )
    : false;

if ($id === false) {
    $_SESSION["flash_error"] = "ID barang tidak valid.";
    header("Location: dashboard.php", true, 303);
    exit;
}

// Identitas admin dari session
$actorId = filter_var(
    $_SESSION["user_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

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
    http_response_code(403);
    exit("Identitas pengguna tidak valid.");
    }

try {
    $pdo->beginTransaction();

    // Kunci barang selama proses
    $stmt = $pdo->prepare("
        SELECT id, sku, name, is_active
        FROM products
        WHERE id = :id
        FOR UPDATE
    ");

    $stmt->execute(["id" => $id]);
    $barang = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$barang || (int) $barang["is_active"] !== 1) {
        throw new DomainException(
            "Barang tidak ditemukan atau sudah nonaktif."
        );
    }

    // Periksa stok aktual dan kunci saldo
    $stmtStok = $pdo->prepare("
        SELECT quantity
        FROM stock_balances
        WHERE product_id = :id
        FOR UPDATE
    ");

    $stmtStok->execute(["id" => $id]);
    $stok = $stmtStok->fetchColumn();

    if ($stok === false) {
        throw new DomainException(
            "Saldo stok tidak ditemukan. Barang tidak dapat dihapus."
        );
    }

    if ((int) $stok !== 0) {
        throw new DomainException(
            "Barang tidak dapat dihapus karena masih memiliki stok."
        );
    }

    // Soft delete
    $stmtHapus = $pdo->prepare("
        UPDATE products
        SET is_active = 0
        WHERE id = :id AND is_active = 1
    ");

    $stmtHapus->execute(["id" => $id]);

    if ($stmtHapus->rowCount() !== 1) {
        throw new RuntimeException(
            "Gagal menonaktifkan barang."
        );
    }

    // Catat riwayat penonaktifan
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
        "old_values" => json_encode([
            "sku" => $barang["sku"],
            "name" => $barang["name"],
            "is_active" => 1
        ], JSON_THROW_ON_ERROR),
        "new_values" => json_encode([
            "sku" => $barang["sku"],
            "name" => $barang["name"],
            "is_active" => 0
        ], JSON_THROW_ON_ERROR)
    ]);

    $pdo->commit();

    unset($_SESSION["csrf_hapus_barang"]);

    $_SESSION["flash_success"] =
        "Barang berhasil dinonaktifkan.";

} catch (DomainException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $_SESSION["flash_error"] = $e->getMessage();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Hapus barang gagal: " . $e->getMessage());

    $_SESSION["flash_error"] =
        "Terjadi kesalahan saat menonaktifkan barang.";
}

header("Location: dashboard.php", true, 303);
exit;
