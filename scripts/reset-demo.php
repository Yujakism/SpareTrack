
<?php

// =====================================
// SPARETRACK AUTOMATIC DEMO RESET
// =====================================

// Hanya boleh dijalankan melalui terminal
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Akses ditolak.");
}

require_once __DIR__ . "/../config/database.php";

// =====================================
// VALIDASI MODE APLIKASI
// =====================================

if (($appMode ?? "") !== "demo") {
    exit("Reset dibatalkan: bukan mode demo.\n");
}

// Memastikan database yang aktif
$activeDatabase = $pdo->query(
    "SELECT DATABASE()"
)->fetchColumn();

// Daftar database demo yang diizinkan
$allowedDemoDatabases = [
    "sparetrack_demo_db",
    "yuzakism_sparetrack_demo_db"
];

// Memastikan reset hanya berjalan pada database demo
if (!in_array($activeDatabase, $allowedDemoDatabases, true)) {
    fwrite(
        STDERR,
        "Reset dibatalkan: database tidak valid.\n"
    );

    exit(1);
}
// =====================================
// RESET DATABASE LOCK
// =====================================

require_once __DIR__ . "/../includes/demo-lock.php";

// Menunggu aktivitas pengunjung selesai
if (!acquireDemoLock($pdo, 30)) {

    echo "Reset dibatalkan: database sedang sibuk.\n";
    exit(1);

}

register_shutdown_function(static function () use ($pdo) {

    try {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        releaseDemoLock($pdo);

    } catch (Throwable $e) {

        error_log(
            "Reset lock error: " . $e->getMessage()
        );

    }

});

echo "[OK] Database lock berhasil diperoleh.\n";
echo "Mode aplikasi: demo\n";
echo "Database: " . $activeDatabase . "\n";
echo "Memulai proses reset...\n\n";

// =====================================
// URUTAN PENGHAPUSAN DATA
// =====================================

$tables = [
    "equipment_loans",
    "equipment_assets",
    "product_edit_logs",
    "stock_transaction_items",
    "stock_transactions",
    "stock_balances",
    "products",
    "categories",
    "suppliers",
    "users"
];

// Urutan INSERT data awal
$seedTables = [
    "categories",
    "suppliers",
    "users",
    "products",
    "stock_balances",
    "stock_transactions",
    "stock_transaction_items"
];

try {

    // =====================================
    // VALIDASI STORAGE ENGINE
    // =====================================

    $stmt = $pdo->prepare("
        SELECT TABLE_NAME, ENGINE
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = :database
        AND TABLE_TYPE = 'BASE TABLE'
    ");

    $stmt->execute([
        "database" => $activeDatabase
    ]);

    $engines = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach ($tables as $table) {

        if (($engines[$table] ?? "") !== "InnoDB") {

            throw new RuntimeException(
                "Tabel $table tidak tersedia atau bukan InnoDB."
            );

        }

    }

    echo "[OK] Storage engine tervalidasi.\n";

    // =====================================
    // MEMBACA FILE SEED
    // =====================================

    $seedPath = __DIR__ . "/../database/demo_seed.sql";

    if (!is_readable($seedPath)) {

        throw new RuntimeException(
            "File demo_seed.sql tidak ditemukan atau tidak dapat dibaca."
        );

    }

    $sql = file_get_contents($seedPath);

    if ($sql === false || trim($sql) === "") {

        throw new RuntimeException(
            "File seed kosong atau gagal dibaca."
        );

    }

    // =====================================
    // MEMBERSIHKAN FORMAT FILE SQL
    // =====================================

    // Menghapus UTF-8 BOM
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);

    // Menyeragamkan format baris
    $sql = str_replace(
        ["\r\n", "\r"],
        "\n",
        $sql
    );

    // Menghapus komentar SQL satu baris
    $sql = preg_replace(
        '/^[ \t]*--[^\n]*/m',
        '',
        $sql
    );

    // =====================================
    // MEMISAHKAN BLOK INSERT
    // =====================================

    $statements = explode(";", $sql);

    $statements = array_values(
        array_filter(
            array_map("trim", $statements),
            static fn($statement) => $statement !== ""
        )
    );

    // =====================================
    // DEBUGGING FILE SQL
    // =====================================

    echo "\nMemeriksa file seed...\n";

    echo "Jumlah blok SQL ditemukan: "
        . count($statements) . "\n";

    echo "Jumlah blok SQL diharapkan: "
        . count($seedTables) . "\n\n";

    foreach ($statements as $index => $statement) {

        echo "Blok " . ($index + 1) . ": "
            . substr($statement, 0, 60)
            . "\n";

    }

    echo "\n";

    // =====================================
    // VALIDASI JUMLAH BLOK INSERT
    // =====================================

    if (count($statements) !== count($seedTables)) {

        throw new RuntimeException(
            "Jumlah blok INSERT pada seed tidak sesuai."
        );

    }

    // =====================================
    // VALIDASI URUTAN INSERT
    // =====================================

    foreach ($statements as $index => $statement) {

        $expectedTable = $seedTables[$index];

        if (!preg_match(
            '/^INSERT\s+INTO\s+`([a-z_]+)`\s*\(/i',
            $statement,
            $matches
        )) {

            throw new RuntimeException(
                "Seed mengandung perintah yang tidak valid."
            );

        }

        if ($matches[1] !== $expectedTable) {

            throw new RuntimeException(
                "Urutan INSERT tidak sesuai. "
                . "Diharapkan: $expectedTable, "
                . "ditemukan: " . $matches[1]
            );

        }

    }

    echo "[OK] File seed tervalidasi.\n\n";

    // Menggunakan native prepared statements
    $pdo->setAttribute(
        PDO::ATTR_EMULATE_PREPARES,
        false
    );

    // Timestamp seed menggunakan UTC
    $pdo->exec("SET time_zone = '+00:00'");

    // =====================================
    // MULAI DATABASE TRANSACTION
    // =====================================

    $pdo->beginTransaction();

    echo "Membersihkan data lama...\n\n";

    foreach ($tables as $table) {

        $deleted = $pdo->exec(
            "DELETE FROM `$table`"
        );

        echo "[OK] $table: "
            . $deleted
            . " data dihapus.\n";

    }

    // =====================================
    // MEMULIHKAN DATA AWAL
    // =====================================

    echo "\nMemulihkan data awal...\n\n";

    foreach ($statements as $index => $statement) {

        $stmt = $pdo->prepare($statement);
        $stmt->execute();

        echo "[OK] "
            . $seedTables[$index]
            . " dipulihkan.\n";

    }

    // =====================================
    // VALIDASI JUMLAH DATA
    // =====================================

    echo "\nMemvalidasi hasil reset...\n\n";

    $expectedCounts = [
        "categories" => 5,
        "suppliers" => 6,
        "users" => 2,
        "products" => 15,
        "stock_balances" => 15,
        "stock_transactions" => 13,
        "stock_transaction_items" => 16,
        "equipment_assets" => 0,
        "equipment_loans" => 0,
        "product_edit_logs" => 0
    ];

    foreach ($expectedCounts as $table => $expected) {

        $actual = (int) $pdo->query(
            "SELECT COUNT(*) FROM `$table`"
        )->fetchColumn();

        if ($actual !== $expected) {

            throw new RuntimeException(
                "Jumlah data $table tidak sesuai. "
                . "Diharapkan: $expected, "
                . "ditemukan: $actual."
            );

        }

        echo "[OK] $table: $actual record.\n";

    }

    // =====================================
    // VALIDASI TOTAL STOK
    // =====================================

    $totalStock = (int) $pdo->query("
        SELECT COALESCE(SUM(quantity), 0)
        FROM stock_balances
    ")->fetchColumn();

    if ($totalStock !== 1970) {

        throw new RuntimeException(
            "Total stok setelah reset tidak sesuai. "
            . "Diharapkan: 1970, "
            . "ditemukan: $totalStock."
        );

    }

    echo "\n[OK] Total stok: $totalStock pcs.\n";

    // =====================================
    // COMMIT
    // =====================================

    $pdo->commit();

    echo "\n";
    echo "=====================================\n";
    echo "RESET DATABASE DEMO BERHASIL!\n";
    echo "=====================================\n";
    echo "Database   : $activeDatabase\n";
    echo "Total stok : $totalStock pcs\n";
    echo "Waktu      : " . date("Y-m-d H:i:s") . "\n";
    echo "=====================================\n";

} catch (Throwable $e) {

    // =====================================
    // ROLLBACK APABILA GAGAL
    // =====================================

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

        echo "\n[ROLLBACK] Perubahan database dibatalkan.\n";

    }

    echo "\n";
    echo "=====================================\n";
    echo "RESET DATABASE DEMO GAGAL!\n";
    echo "=====================================\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "=====================================\n";

    exit(1);

}

exit(0);
