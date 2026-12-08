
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

                <form action="logout.php" method="POST" id="stLogoutForm">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION["csrf_logout"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                    >

                    <button
                        type="button"
                        class="st-nav-link st-logout-btn"
                       id="stLogoutTrigger">Keluar
                    </button>
                </form>

            </div>

        </div>

    </div>

</aside>

<!-- LOGOUT CONFIRMATION MODAL -->

<dialog
    class="st-logout-modal"
    id="stLogoutModal"
    aria-labelledby="stLogoutTitle"
    aria-describedby="stLogoutDescription"
>

    <div class="st-logout-icon">

        <svg
            width="30"
            height="30"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M10 17l5-5-5-5"/>
            <path d="M15 12H3"/>
            <path d="M14 3h5a2 2 0 0 1 2 2v14
                     a2 2 0 0 1-2 2h-5"/>
        </svg>

    </div>

    <h2 id="stLogoutTitle">
        Keluar dari akun?
    </h2>

    <p id="stLogoutDescription">
        Apakah kamu yakin ingin keluar dari akun SpareTrack?
    </p>

    <div class="st-logout-actions">

        <button
            type="button"
            class="st-logout-cancel"
            id="stLogoutCancel"
            autofocus
        >
            Batal
        </button>

        <button
            type="submit"
            form="stLogoutForm"
            class="st-logout-confirm"
        >
            Ya, Keluar
        </button>

    </div>

</dialog>

<script src="assets/js/sidebar.js" defer></script>
