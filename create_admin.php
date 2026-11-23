
<?php


// Jalankan hanya dari terminal lokal.
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Akses ditolak.");
}
require_once __DIR__ . "/config/database.php";

$username = "admin";
$email = "admin@sparetrack.local";

// Masukkan password melalui terminal tanpa menyimpannya di kode.
echo "Masukkan password admin: ";
$password = rtrim(fgets(STDIN), "\r\n");

if (strlen($password) < 12) {
    exit("Password minimal 12 karakter.\n");
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "INSERT INTO users (username, email, password, role)
     VALUES (:username, :email, :password, :role)"
);

try {
    $stmt->execute([
        "username" => $username,
        "email" => $email,
        "password" => $hash,
        "role" => "admin"
    ]);

    echo "Akun admin berhasil dibuat.\n";

} catch (PDOException $e) {
    echo "Gagal membuat admin. Periksa apakah akun sudah ada.\n";
}
