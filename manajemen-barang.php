
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

function h($value): string {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

/* =====================================
   STATISTIK STATUS PRODUK
   ===================================== */

$sqlStatistik = "
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(is_active = 1), 0) AS aktif,
        COALESCE(SUM(is_active = 0), 0) AS nonaktif
    FROM products
";

$statistik = $pdo->query($sqlStatistik)
    ->fetch(PDO::FETCH_ASSOC);

/* =====================================
   DATA LENGKAP SEMUA BARANG
   ===================================== */

$sqlBarang = "
    SELECT
        p.id,
        p.sku,
        p.name,
        c.name AS kategori,
        s.name AS supplier,
        p.unit,
        p.minimum_stock,
        p.purchase_price,
        p.rack_location,
        p.description,
        p.is_active,
        p.created_at,
        p.updated_at,
        sb.quantity AS stok

    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.id

    LEFT JOIN suppliers s
        ON p.supplier_id = s.id

    LEFT JOIN stock_balances sb
        ON p.id = sb.product_id

    ORDER BY p.id DESC
";

$daftarBarang = $pdo->query($sqlBarang)
    ->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manajemen Barang - SpareTrack</title>

    <link rel="stylesheet"
          href="assets/css/dashboard.css">

    <link rel="stylesheet"
          href="assets/css/sidebar.css">

    <link rel="stylesheet"
          href="assets/css/manajemen-barang.css">
</head>

<body>

<div class="st-layout">

    <?php require __DIR__ . "/includes/sidebar.php"; ?>

    <main class="main-content st-content">

        <div class="management-page">

            <header class="management-header">
                <h1>Manajemen Barang</h1>
                <p>
                    Informasi lengkap seluruh sparepart gudang.
                </p>
            </header>

            <!-- RINGKASAN PRODUK -->
            <div class="management-stats">

                <div class="management-stat">
                    <span>Total Produk</span>
                    <strong>
                        <?= number_format((int)$statistik["total"], 0, ",", ".") ?>
                    </strong>
                </div>

                <div class="management-stat">
                    <span>Produk Aktif</span>
                    <strong>
                        <?= number_format((int)$statistik["aktif"], 0, ",", ".") ?>
                    </strong>
                </div>

                <div class="management-stat">
                    <span>Produk Nonaktif</span>
                    <strong>
                        <?= number_format((int)$statistik["nonaktif"], 0, ",", ".") ?>
                    </strong>
                </div>

            </div>

            <!-- TABEL BARANG -->
            <section class="management-section">

                <div class="management-section-header">
                    <h2>Daftar Seluruh Barang</h2>
                    <p>
                        Termasuk barang aktif dan nonaktif.
                    </p>
                </div>

                <div class="management-table-wrap">

                    <table class="management-table">

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>SKU</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Supplier</th>
                                <th>Satuan</th>
                                <th>Stok Aktual</th>
                                <th>Stok Minimum</th>
                                <th>Harga Beli</th>
                                <th>Lokasi Rak</th>
                                <th>Deskripsi</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                                <th>Diperbarui</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($daftarBarang)): ?>

                                <tr>
                                    <td colspan="14">
                                        Belum ada barang yang terdaftar.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($daftarBarang as $barang): ?>

                                    <tr>
                                        <td>
                                            <?= (int)$barang["id"] ?>
                                        </td>

                                        <td><?= h($barang["sku"]) ?></td>

                                        <td><?= h($barang["name"]) ?></td>

                                        <td><?= h($barang["kategori"] ?? "-") ?></td>

                                        <td><?= h($barang["supplier"] ?? "-") ?></td>

                                        <td><?= h($barang["unit"]) ?></td>

                                        <td>
                                            <?= $barang["stok"] === null
                                                ? "Belum dicatat"
                                                : number_format(
                                                    (int)$barang["stok"],
                                                    0, ",", "."
                                                ) ?>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                (int)$barang["minimum_stock"],
                                                0, ",", "."
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= $barang["purchase_price"] === null
                                                ? "-"
                                                : "Rp " . number_format(
                                                    (float)$barang["purchase_price"],
                                                    2, ",", "."
                                                ) ?>
                                        </td>

                                        <td>
                                            <?= h($barang["rack_location"] ?: "-") ?>
                                        </td>

                                        <td class="management-description">
                                            <?= h($barang["description"] ?: "-") ?>
                                        </td>

                                        <td>
                                            <?php if ((int)$barang["is_active"] === 1): ?>
                                                <span class="management-status status-active">
                                                    Aktif
                                                </span>
                                            <?php else: ?>
                                                <span class="management-status status-inactive">
                                                    Nonaktif
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?= h($barang["created_at"]) ?>
                                        </td>

                                        <td>
                                            <?= h($barang["updated_at"]) ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </div>

    </main>

</div>

</body>
</html>
