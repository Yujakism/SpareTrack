
<?php

// =====================================
// SPARETRACK DEMO DATABASE LOCK
// =====================================

function getDemoLockName(PDO $pdo): string
{
    $database = $pdo->query(
        "SELECT DATABASE()"
    )->fetchColumn();

    return "sparetrack_demo_" . sha1((string) $database);
}

// Mengambil database lock
function acquireDemoLock(
    PDO $pdo,
    int $timeout = 0
): bool {

    $stmt = $pdo->prepare("
        SELECT GET_LOCK(:lock_name, :timeout)
    ");

    $stmt->bindValue(
        ":lock_name",
        getDemoLockName($pdo),
        PDO::PARAM_STR
    );

    $stmt->bindValue(
        ":timeout",
        $timeout,
        PDO::PARAM_INT
    );

    $stmt->execute();

    return (int) $stmt->fetchColumn() === 1;
}

// Melepaskan database lock
function releaseDemoLock(PDO $pdo): void
{
    $stmt = $pdo->prepare("
        SELECT RELEASE_LOCK(:lock_name)
    ");

    $stmt->execute([
        "lock_name" => getDemoLockName($pdo)
    ]);
}
