
<?php

require_once __DIR__ . "/config/database.php";

$stmt = $pdo->query(
    "SELECT id, name, description FROM categories ORDER BY id"
);

$categories = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>SpareTrack - Inventory System</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            padding: 40px;
        }

        .container {
            max-width: 700px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
        }

        h1 {
            color: #1e293b;
        }

        li {
            padding: 8px 0;
        }
    </style>
</head>

<body>

    <div class="container">

        <h1>SpareTrack</h1>

        <p>Warehouse Inventory Management System</p>

        <h3>Koneksi Database Berhasil!</h3>

        <h4>Daftar Kategori Sparepart:</h4>

        <ul>
            <?php foreach ($categories as $category): ?>
                <li>
                    <?= htmlspecialchars(
                        $category["name"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </li>
            <?php endforeach; ?>
        </ul>

    </div>

</body>
</html>
