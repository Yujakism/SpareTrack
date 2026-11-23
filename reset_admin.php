
<?php


// Hanya boleh dijalankan melalui terminal.
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Akses ditolak.");
}
require_once __DIR__ . "/config/database.php";

echo "Masukkan password admin baru: ";
$passwordBaru = rtrim(fgets(STDIN), "\r\n");

if (strlen($passwordBaru) < 12) {
    exit("Password minimal 12 karakter.\n");
}

$hashBaru = password_hash(
    $passwordBaru,
    PASSWORD_DEFAULT
);

$stmt = $pdo->prepare(
    "UPDATE users
     SET password = :password
     WHERE username = :username
       AND role = :role"
);

$stmt->execute([
    "password" => $hashBaru,
    "username" => "admin",
    "role" => "admin"
]);

if ($stmt->rowCount() === 1) {
    echo "Password admin berhasil direset.\n";
} else {
    echo "Akun admin tidak ditemukan atau tidak berubah.\n";
}
