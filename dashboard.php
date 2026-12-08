<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";
if (empty($_SESSION["csrf_hapus_barang"])) {
    $_SESSION["csrf_hapus_barang"] =
        bin2hex(random_bytes(32));
}
// Ambil pesan notifikasi dari session
$pesanSukses = $_SESSION["flash_success"] ?? null;
$pesanError = $_SESSION["flash_error"] ?? null;
unset($_SESSION["flash_error"]);

// Hapus pesan agar hanya tampil sekali
unset($_SESSION["flash_success"]);


$username = htmlspecialchars(
    $_SESSION["username"] ?? "Pengguna",
    ENT_QUOTES,
    "UTF-8"
);

/* Menghitung total jenis sparepart aktif */
$sqlTotalBarang = "
    SELECT COUNT(*)
    FROM products
    WHERE is_active = 1
";

$stmtTotalBarang = $pdo->query($sqlTotalBarang);

$totalBarang = (int) $stmtTotalBarang->fetchColumn();


/* Menghitung jumlah barang dengan stok menipis */
$sqlStokMenipis = "
    SELECT COUNT(*)
    FROM products p

    INNER JOIN stock_balances sb
        ON p.id = sb.product_id

    WHERE p.is_active = 1

    AND sb.quantity > 0

    AND sb.quantity <= p.minimum_stock
";

$stmtStokMenipis = $pdo->query($sqlStokMenipis);

$stokMenipis = (int) $stmtStokMenipis->fetchColumn();


/* =====================================
   MENGHITUNG TOTAL BARANG MASUK
   ===================================== */

$sqlBarangMasuk = "
    SELECT COALESCE(SUM(ti.quantity), 0)
    FROM stock_transactions t

    INNER JOIN stock_transaction_items ti
        ON t.id = ti.transaction_id

    WHERE t.type = 'IN'
";

$stmtBarangMasuk = $pdo->query($sqlBarangMasuk);

$barangMasuk = (int) $stmtBarangMasuk->fetchColumn();


/* =====================================
   MENGHITUNG TOTAL BARANG KELUAR
   ===================================== */

$sqlBarangKeluar = "
    SELECT COALESCE(SUM(ti.quantity), 0)
    FROM stock_transactions t

    INNER JOIN stock_transaction_items ti
        ON t.id = ti.transaction_id

    WHERE t.type = 'OUT'
";

$stmtBarangKeluar = $pdo->query($sqlBarangKeluar);

$barangKeluar = (int) $stmtBarangKeluar->fetchColumn();

/* =====================================
   MENGHITUNG TOTAL STOK TERSEDIA
   ===================================== */

$sqlTotalStok = "
    SELECT COALESCE(SUM(quantity), 0)
    FROM stock_balances
";

$stmtTotalStok = $pdo->query($sqlTotalStok);

$totalStok = (int) $stmtTotalStok->fetchColumn();


/* =====================================
   AKTIVITAS TRANSAKSI TERBARU
   ===================================== */

$sqlAktivitas = "
    SELECT
        t.transaction_code,
        t.transaction_date,
        t.type,
        p.sku,
        p.name AS nama_barang,
        ti.quantity,
        u.username AS petugas

    FROM stock_transactions t

    INNER JOIN stock_transaction_items ti
        ON t.id = ti.transaction_id

    INNER JOIN products p
        ON ti.product_id = p.id

    INNER JOIN users u
        ON t.user_id = u.id

    ORDER BY
        t.transaction_date DESC,
        t.id DESC,
        ti.id DESC

    LIMIT 8
";

$stmtAktivitas = $pdo->query($sqlAktivitas);

$aktivitasTerbaru = $stmtAktivitas->fetchAll(
    PDO::FETCH_ASSOC
);

/* =====================================
   MENGAMBIL DAFTAR STOK SPAREPART
   ===================================== */

$sqlDaftarStok = "
    SELECT
        p.id,
        p.sku,
        p.name,
        c.name AS kategori,
        sb.quantity AS stok,
        p.minimum_stock

    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.id

    LEFT JOIN stock_balances sb
        ON p.id = sb.product_id

    WHERE p.is_active = 1

    ORDER BY p.sku ASC
";

$stmtDaftarStok = $pdo->query($sqlDaftarStok);

$daftarStok = $stmtDaftarStok->fetchAll(
    PDO::FETCH_ASSOC
);


?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard - SpareTrack</title>
    <link rel="stylesheet" href="assets/css/demo.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
</head>

<body>

    <div class="st-layout">
        <?php require __DIR__ . "/includes/sidebar.php"; ?>

        <main class="main-content st-content">

        <header class="topbar">
            <h3>Dashboard</h3>

            <span>
                Halo, <?= $username ?>
            </span>
        </header>

        <!-- Flash messages are displayed inside the page, not in <head>. -->
        <?php if ($pesanSukses): ?>
            <div class="flash-success" role="status">
                <span><?= htmlspecialchars($pesanSukses, ENT_QUOTES, "UTF-8") ?></span>
            </div>
        <?php endif; ?>

        <?php if ($pesanError): ?>
            <div class="flash-error" role="alert">
                <?= htmlspecialchars($pesanError, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

    <section class="dashboard-content">
             <h1>Dashboard SpareTrack</h1>

            <p>
                Selamat datang di sistem
                manajemen stok gudang.
            </p>

        <div class="stats-grid">

            <div class="stat-card">
                <div class="stat-label">Total Barang</div>

                <h2>
                    <?= number_format($totalBarang, 0, ',', '.') ?>
                </h2>

                <p>Jenis sparepart terdaftar</p>
            </div>

            <div class="stat-card">

                <div class="stat-label">
                    Stok Menipis
                </div>

                    <h2>
                        <?= number_format($stokMenipis, 0, ',', '.') ?>
                    </h2>

                        <p>Barang perlu restock</p>

            </div>


    
            <div class="stat-card">

                <div class="stat-label">
                    Barang Masuk
                </div>

                    <h2>
                        <?= number_format($barangMasuk, 0, ',', '.') ?>
                    </h2>

                        <p>Total unit masuk (kumulatif)</p>

            </div>


    
            <div class="stat-card">

                <div class="stat-label">
                    Barang Keluar
                </div>

                    <h2>
                    <?= number_format($barangKeluar, 0, ',', '.') ?>
                    </h2>

                        <p>Total unit keluar (kumulatif)</p>
            </div>

            <div class="stat-card stat-card-total">

                <div class="stat-label">
                    Total Stok Tersedia
                </div>

                    <h2>
                        <?= number_format($totalStok, 0, ',', '.') ?>
                    </h2>

                        <p>Unit barang tersedia di gudang</p>
            </div>



        </div>

        <!-- Tabel Stok Sparepart -->
        <div class="stock-section">

            <div class="stock-header">
                <div>
                    <h2>Stok Sparepart</h2>
                    <p>Daftar persediaan barang gudang</p>
                </div>
                <div class="stock-actions">
                    <a href="tambah-barang.php" class="btn-add">
                        + Tambah Barang
                    </a>
                    <a href="tambah-stok.php" class="btn-add">
                        + Tambah Stok
                    </a>
                    <a href="barang-keluar.php" class="btn-add">
                        + Barang Keluar
                    </a>
                </div>
            </div>

            <div class="stock-search">
                <input
                    type="search"
                    placeholder="Cari sparepart...">
            </div>

            <div class="table-responsive">
                <table class="stock-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                                        </thead>                
                    <tbody>

                    <?php foreach ($daftarStok as $barang): ?>

                        <?php
                        $stok = $barang["stok"];

                        if ($stok === null) {
                            $status = "Belum Dicatat";
                            $statusClass = "status-unrecorded";
                        } elseif ($stok == 0) {
                            $status = "Habis";
                            $statusClass = "status-empty";
                        } elseif ($stok <= $barang["minimum_stock"]) {
                            $status = "Menipis";
                            $statusClass = "status-low";
                        } else {
                            $status = "Aman";
                            $statusClass = "status-safe";
                        }
                        ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($barang["sku"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($barang["name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($barang["kategori"] ?? "-") ?>
                            </td>

                            <td>
                                <?= $stok === null
                                    ? "-"
                                    : number_format($stok, 0, ",", ".") ?>
                            </td>

                            <td>
                                <span class="status <?= $statusClass ?>">
                                    <?= $status ?>
                                </span>
                            </td>
                            <td>
                                <a
                                    href="edit-barang.php?id=<?= (int) $barang['id'] ?>"
                                    class="btn-edit">
                                    Edit
                                </a>
                                <button
                                    type="button"
                                    class="btn-delete"
                                    data-id="<?= (int) $barang['id'] ?>"
                                    data-sku="<?= htmlspecialchars($barang['sku'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-name="<?= htmlspecialchars($barang['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-stock="<?= $barang['stok'] === null ? 'Belum dicatat' : (int) $barang['stok'] ?>">
                                    Hapus
                                </button>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

        </div>

<!-- AKTIVITAS TRANSAKSI TERBARU -->
<div class="activity-section">

    <div class="activity-header">
        <h2>Aktivitas Transaksi Terbaru</h2>
        <p>Riwayat barang masuk dan keluar gudang</p>
    </div>

    <div class="table-responsive">
        <table class="activity-table">

            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode Transaksi</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Petugas</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($aktivitasTerbaru)): ?>

                    <tr>
                        <td colspan="6">
                            Belum ada aktivitas transaksi.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($aktivitasTerbaru as $aktivitas): ?>

                        <tr>
                            <td>
                                <?= date(
                                    "d/m/Y H:i",
                                    strtotime($aktivitas["transaction_date"])
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $aktivitas["transaction_code"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $aktivitas["nama_barang"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?php if ($aktivitas["type"] === "IN"): ?>

                                    <span class="activity-badge activity-in">
                                        Masuk
                                    </span>

                                <?php else: ?>

                                    <span class="activity-badge activity-out">
                                        Keluar
                                    </span>

                                <?php endif; ?>
                            </td>

                            <td>
                                <?= number_format(
                                    (int) $aktivitas["quantity"],
                                    0,
                                    ",",
                                    "."
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $aktivitas["petugas"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>
    </div>

</div>

    </section>

</main>

    </div> <!-- .st-layout -->

<dialog id="hapusModal" class="hapus-modal">

    <h2>Yakin ingin menghapus barang?</h2>

    <p class="modal-description">
        Barang berikut akan dinonaktifkan dari daftar sparepart.
    </p>

    <div class="modal-details">

        <p>
            <strong>ID Barang:</strong>
            <span id="hapusId"></span>
        </p>

        <p>
            <strong>Kode Barang:</strong>
            <span id="hapusSku"></span>
        </p>

        <p>
            <strong>Nama Barang:</strong>
            <span id="hapusNama"></span>
        </p>

        <p>
            <strong>Stok Tersedia:</strong>
            <span id="hapusStok"></span>
        </p>

    </div>

    <p class="modal-warning">
        Barang dengan stok tersisa tidak dapat dinonaktifkan.
        Riwayat transaksi akan tetap disimpan.
    </p>

    <form method="POST" action="hapus-barang.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_hapus_barang'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <input
            type="hidden"
            name="product_id"
            id="hapusProductId"
        >

        <div class="modal-actions">

            <button
                type="button"
                id="batalHapus"
                class="btn-cancel-delete"
            >
                Batal
            </button>

            <button
                type="submit"
                class="btn-confirm-delete"
            >
                Hapus Barang
            </button>

        </div>

    </form>

</dialog>


<script src="assets/js/hapus-barang.js"></script>
<script src="assets/js/flash-message.js"></script>

</body>
</html>
