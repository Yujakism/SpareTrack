
<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/config/database.php";

function h($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

/* =====================================
   FILTER TANGGAL
   ===================================== */

$tanggal = $_GET["tanggal"] ?? "";

if (!is_string($tanggal)) {
    $tanggal = "";
}

$tanggal = trim($tanggal);
$errorTanggal = "";

if ($tanggal !== "") {
    $date = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $tanggal
    );

    if (
        !$date ||
        $date->format("Y-m-d") !== $tanggal
    ) {
        $errorTanggal = "Format tanggal tidak valid.";
    }
}

/* =====================================
   RIWAYAT TRANSAKSI
   ===================================== */

$sqlTransaksi = "
    SELECT
        t.id,
        t.transaction_code,
        t.transaction_date,
        t.type,
        t.recipient,
        t.notes,

        p.sku,
        p.name AS nama_barang,
        p.unit,

        ti.quantity,

        u.username AS petugas,
        s.name AS supplier

    FROM stock_transactions t

    INNER JOIN stock_transaction_items ti
        ON t.id = ti.transaction_id

    INNER JOIN products p
        ON ti.product_id = p.id

    LEFT JOIN users u
        ON t.user_id = u.id

    LEFT JOIN suppliers s
        ON t.supplier_id = s.id
";

$parameters = [];

if ($tanggal !== "" && $errorTanggal === "") {

    $sqlTransaksi .= "
        WHERE t.transaction_date >= :mulai
          AND t.transaction_date < :akhir
    ";

    $parameters["mulai"] = $tanggal . " 00:00:00";

    $parameters["akhir"] = $date
        ->modify("+1 day")
        ->format("Y-m-d") . " 00:00:00";
}

$sqlTransaksi .= "
    ORDER BY
        t.transaction_date DESC,
        t.id DESC,
        ti.id DESC
";

$daftarTransaksi = [];

if ($errorTanggal === "") {
    $stmtTransaksi = $pdo->prepare($sqlTransaksi);
    $stmtTransaksi->execute($parameters);

    $daftarTransaksi = $stmtTransaksi->fetchAll(
        PDO::FETCH_ASSOC
    );
}

$totalDetail = count($daftarTransaksi);

$totalTransaksi = count(array_unique(
    array_column($daftarTransaksi, "id")
));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Riwayat Transaksi - SpareTrack</title>

    <link
        rel="stylesheet"
        href="assets/css/dashboard.css"
    >

    <link
        rel="stylesheet"
        href="assets/css/sidebar.css"
    >

    <link
        rel="stylesheet"
        href="assets/css/transaksi.css"
    >
</head>

<body>

<div class="st-layout">

    <?php require __DIR__ . "/includes/sidebar.php"; ?>

    <main class="main-content st-content">

        <div class="transaction-page">

            <header class="transaction-header">
                <h1>Riwayat Transaksi</h1>
                <p>
                    Seluruh aktivitas barang masuk
                    dan keluar gudang.
                </p>
            </header>

            <section class="transaction-section">

                <!-- FILTER TANGGAL -->
                <form
                    method="GET"
                    action="transaksi.php"
                    class="transaction-filter"
                >

                    <div class="filter-group">
                        <label for="tanggal">
                            Pilih Tanggal
                        </label>

                        <input
                            type="date"
                            id="tanggal"
                            name="tanggal"
                            value="<?= h($tanggal) ?>"
                        >
                    </div>

                    <div class="filter-actions">
                        <button
                            type="submit"
                            class="filter-button"
                        >
                            Filter
                        </button>

                        <a
                            href="transaksi.php"
                            class="reset-button"
                        >
                            Semua Tanggal
                        </a>
                    </div>

                </form>

                <?php if ($errorTanggal !== ""): ?>
                    <div class="transaction-error">
                        <?= h($errorTanggal) ?>
                    </div>
                <?php endif; ?>

                <!-- JUMLAH TRANSAKSI -->
                <div class="transaction-summary">
                    <h2>Daftar Transaksi</h2>

                    <p>
                        <?= number_format(
                            $totalTransaksi,
                            0,
                            ",",
                            "."
                        ) ?>
                        transaksi,

                        <?= number_format(
                            $totalDetail,
                            0,
                            ",",
                            "."
                        ) ?>
                        detail barang
                    </p>
                </div>

                <!-- TABEL -->
                <div class="transaction-table-wrap">

                    <table class="transaction-table">

                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kode Transaksi</th>
                                <th>Jenis</th>
                                <th>SKU</th>
                                <th>Nama Barang</th>
                                <th>Jumlah</th>
                                <th>Petugas</th>
                                <th>Supplier</th>
                                <th>Penerima</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($errorTanggal !== ""): ?>

                            <tr>
                                <td
                                    colspan="10"
                                    class="empty-transaction"
                                >
                                    Perbaiki tanggal yang dipilih.
                                </td>
                            </tr>

                        <?php elseif (empty($daftarTransaksi)): ?>

                            <tr>
                                <td
                                    colspan="10"
                                    class="empty-transaction"
                                >
                                    <?php if ($tanggal !== ""): ?>

                                        Tidak ada transaksi yang
                                        berlangsung pada hari itu.

                                    <?php else: ?>

                                        Belum ada transaksi
                                        yang tercatat.

                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($daftarTransaksi as $transaksi): ?>

                                <tr>
                                    <td>
                                        <?= date(
                                            "d/m/Y H:i",
                                            strtotime(
                                                $transaksi["transaction_date"]
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= h(
                                            $transaksi["transaction_code"]
                                        ) ?>
                                    </td>

                                    <td>
                                        <?php if ($transaksi["type"] === "IN"): ?>

                                            <span class="transaction-badge badge-in">
                                                Masuk
                                            </span>

                                        <?php else: ?>

                                            <span class="transaction-badge badge-out">
                                                Keluar
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= h($transaksi["sku"]) ?>
                                    </td>

                                    <td>
                                        <?= h($transaksi["nama_barang"]) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int) $transaksi["quantity"],
                                            0,
                                            ",",
                                            "."
                                        ) ?>
                                        <?= h($transaksi["unit"]) ?>
                                    </td>

                                    <td>
                                        <?= h(
                                            $transaksi["petugas"] ?? "-"
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= h(
                                            $transaksi["supplier"] ?? "-"
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= h(
                                            $transaksi["recipient"] ?? "-"
                                        ) ?>
                                    </td>

                                    <td class="transaction-notes">
                                        <?= h(
                                            $transaksi["notes"] ?? "-"
                                        ) ?>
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
