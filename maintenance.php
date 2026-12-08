
<?php

http_response_code(503);

header("Retry-After: 10");
header("Cache-Control: no-store");

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Maintenance - SpareTrack</title>

    <link
        rel="stylesheet"
        href="assets/css/background.css"
    >

    <link
        rel="stylesheet"
        href="assets/css/maintenance.css"
    >

</head>

<body class="maintenance-page">

    <main class="maintenance-card">

        <div class="maintenance-brand">
            SpareTrack
        </div>

        <p class="maintenance-subtitle">
            Warehouse Management System
        </p>

        <div class="maintenance-icon">

            <svg
                width="38"
                height="38"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M20 7v5h-5"/>
                <path d="M4 17v-5h5"/>
                <path d="M6.1 7a7 7 0 0 1 11.5-2L20 12"/>
                <path d="M4 12l2.4 7A7 7 0 0 0 18 17"/>
            </svg>

        </div>

        <h1>Sistem sedang sibuk</h1>

        <p class="maintenance-description">

            SpareTrack sedang memproses aktivitas lain
            atau mengembalikan database demo ke kondisi awal.

            Silakan coba kembali dalam beberapa saat.

        </p>

        <a
            href="dashboard.php"
            class="maintenance-button"
        >
            Kembali ke Dashboard
        </a>

        <div class="maintenance-footer">
            Public Demo • Automatic Database Reset
        </div>

    </main>

</body>

</html>
