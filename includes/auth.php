
<?php

require_once __DIR__ . "/../config/database.php";

// Memastikan aplikasi berjalan dalam mode demo
if (($appMode ?? "") !== "demo") {
    http_response_code(403);
    exit("Mode aplikasi tidak valid.");
}

// Memastikan database yang digunakan adalah database demo
$activeDatabase = $pdo->query(
    "SELECT DATABASE()"
)->fetchColumn();

// Daftar database demo yang diizinkan
$allowedDemoDatabases = [
    "sparetrack_demo_db",
    "yuzakism_sparetrack_demo_db"
];

// Validasi database aktif
if (!in_array($activeDatabase, $allowedDemoDatabases, true)) {
    http_response_code(503);
    exit("Database demo tidak valid.");
}
// =====================================
// DEMO DATABASE LOCK
// =====================================

require_once __DIR__ . "/demo-lock.php";

// Menunggu lock maksimal 3 detik
if (!acquireDemoLock($pdo, 3)) {

    header("Location: maintenance.php", true, 303);
    exit;

}

// Lepaskan lock ketika request selesai
register_shutdown_function(static function () use ($pdo) {

    try {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        releaseDemoLock($pdo);

    } catch (Throwable $e) {

        error_log(
            "Demo lock error: " . $e->getMessage()
        );

    }

});
// Menggunakan session khusus demo
if (session_status() === PHP_SESSION_NONE) {

    session_name("SPARETRACK_DEMO");

    session_start();

}

// Mencegah penggunaan session dari aplikasi main
if (session_name() !== "SPARETRACK_DEMO") {
    http_response_code(503);
    exit("Session demo tidak valid.");
}

// Mengambil akun Guest dari database
$stmt = $pdo->prepare(
    "SELECT id, username, role
     FROM users
     WHERE username = :username
     AND role = :role
     LIMIT 1"
);

$stmt->execute([
    "username" => "Guest",
    "role" => "demo"
]);

$guest = $stmt->fetch();

// Jika akun Guest tidak ditemukan
if (!$guest) {

    http_response_code(503);
    exit("Akun Guest belum tersedia.");

}

// Membuat session Guest jika belum tersedia
if (
    !isset($_SESSION["user_id"]) ||
    (int) $_SESSION["user_id"] !== (int) $guest["id"] ||
    ($_SESSION["role"] ?? "") !== "demo" ||
    ($_SESSION["app_mode"] ?? "") !== "demo"
) {

    $_SESSION = [];

    session_regenerate_id(true);

}

// Menetapkan identitas Guest
$_SESSION["user_id"] = $guest["id"];
$_SESSION["username"] = $guest["username"];
$_SESSION["role"] = $guest["role"];
$_SESSION["app_mode"] = "demo";
