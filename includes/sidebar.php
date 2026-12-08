
<?php

$halamanAktif = basename($_SERVER["SCRIPT_NAME"]);

// Token CSRF Logout
if (empty($_SESSION["csrf_logout"])) {
    $_SESSION["csrf_logout"] = bin2hex(random_bytes(32));
}

// Daftar menu sidebar
$menuSidebar = [
    "dashboard.php" => "Dashboard",
    "manajemen-barang.php" => "Manajemen Barang",
    "tambah-barang.php" => "Tambah Barang",
    "tambah-stok.php" => "Tambah Stok",
    "transaksi.php" => "Transaksi",
    "barang-keluar.php" => "Barang Keluar"
];

?>

<aside class="st-sidebar" id="stSidebar">

    <!-- HEADER SIDEBAR -->
    <div class="st-sidebar-header">

        <div class="st-sidebar-brand">
            <h2>SpareTrack</h2>
            <p>Warehouse Management</p>
        </div>

        <!-- HAMBURGER MOBILE -->
        <button
            type="button"
            class="st-menu-toggle"
            id="stMenuToggle"
            aria-label="Buka menu navigasi"
            aria-controls="stSidebarCollapse"
            aria-expanded="false"
        >
            <span></span>
            <span></span>
            <span></span>
        </button>

    </div>

    <!-- COLLAPSIBLE MENU -->
    <div class="st-sidebar-collapse" id="stSidebarCollapse">

        <div class="st-sidebar-inner">

            <!-- NAVIGASI -->
            <nav
                class="st-sidebar-nav"
                aria-label="Navigasi utama"
            >

                <?php foreach ($menuSidebar as $url => $label): ?>

                    <a
                        href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                        class="st-nav-link <?= $halamanAktif === $url
                            ? 'is-active' : '' ?>"
                        <?= $halamanAktif === $url
                            ? 'aria-current="page"' : '' ?>
                    >
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </a>

                <?php endforeach; ?>

            </nav>

            <!-- LOGOUT -->
           <div class="st-sidebar-bottom">

            <a
               href="https://github.com/Yujakism/SpareTrack"
                target="_blank"
                rel="noopener noreferrer"  
                class="st-nav-link st-github-link">

                <svg
                width="20"
                height="20"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true">
                <polyline points="16 18 22 12 16 6"/>
                <polyline points="8 6 2 12 8 18"/>
                </svg>

                <span>View Source Code</span>

            </a>

        </div>

        </div>

    </div>

</aside>

<script src="assets/js/sidebar.js" defer></script>
