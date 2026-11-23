
<?php
$halamanAktif = basename($_SERVER["SCRIPT_NAME"]);

// Membuat token CSRF Logout jika belum tersedia
if (empty($_SESSION["csrf_logout"])) {
    $_SESSION["csrf_logout"] = bin2hex(random_bytes(32));
}
?>

<?php
// Menentukan halaman aktif
$halamanAktif = basename($_SERVER["SCRIPT_NAME"]);
?>

<aside class="st-sidebar">

    <!-- LOGO -->
    <div class="st-sidebar-brand">
        <h2>SpareTrack</h2>
        <p>Warehouse Management</p>
    </div>

    <!-- MENU NAVIGASI -->
    <nav class="st-sidebar-nav" aria-label="Navigasi utama">

        <a
            href="/sparetrack/dashboard.php"
            class="st-nav-link <?= $halamanAktif === 'dashboard.php'
                ? 'is-active' : '' ?>"
        >
            Dashboard
        </a>

        <a
            href="/sparetrack/manajemen-barang.php"
            class="st-nav-link <?= $halamanAktif === 'manajemen-barang.php'
                ? 'is-active'
                : '' ?>"
        >
            Manajemen Barang
        </a>

        <a
            href="/sparetrack/tambah-barang.php"
            class="st-nav-link <?= $halamanAktif === 'tambah-barang.php'
                ? 'is-active' : '' ?>"
        >
            Tambah Barang
        </a>

        <a
            href="/sparetrack/tambah-stok.php"
            class="st-nav-link <?= $halamanAktif === 'tambah-stok.php'
                ? 'is-active' : '' ?>"
        >
            Tambah Stok
        </a>

        <a
            href="/sparetrack/transaksi.php"
            class="st-nav-link <?= $halamanAktif === 'transaksi.php'
                ? 'is-active' : '' ?>"
        >
            Transaksi
        </a>

        <a
            href="/sparetrack/barang-keluar.php"
            class="st-nav-link <?= $halamanAktif === 'barang-keluar.php'
                ? 'is-active' : '' ?>"
        >
            Barang Keluar
        </a>

    </nav>

    <!-- BAGIAN BAWAH -->
    
    <div class="st-sidebar-bottom">

        <form action="/sparetrack/logout.php" method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION["csrf_logout"],
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>"
            >

            <button type="submit" class="st-nav-link st-logout-btn">
                Keluar
            </button>

        </form>

    </div>


</aside>
