
<?php

session_start();
require_once __DIR__ . "/config/database.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Username dan password wajib diisi.";
    } else {

        $stmt = $pdo->prepare(
            "SELECT id, username, password, role
             FROM users
             WHERE username = :username
             LIMIT 1"
        );

        $stmt->execute([
            "username" => $username
        ]);

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];

            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Username atau password salah.";
        }
    }
}
?>
    
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login - SpareTrack</title>

    <!-- CSS Global -->
    <link rel="stylesheet"
          href="assets/css/style.css">

    <!-- CSS Khusus Login -->
    <link rel="stylesheet"
          href="assets/css/login.css">
</head>

<body>

    <div class="login-box">

        <!-- HEADER LOGIN -->
        <div class="login-header">
            <h2>Log in</h2>

            <div class="login-brand">
                SpareTrack
            </div>
        </div>

        <!-- FORM LOGIN -->
        <div class="login-content">

            <?php if ($error): ?>
                <p class="error">
                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <div class="input-group">
                    <input
                        type="text"
                        name="username"
                        placeholder="Username"
                        autocomplete="username"
                        required
                    >
                </div>

                
<div class="input-group password-group">

    <input
        type="password"
        id="password"
        name="password"
        placeholder="Password"
        autocomplete="current-password"
        required
    >

    <button
        type="button"
        class="toggle-password"
        id="togglePassword"
        aria-label="Tampilkan password"
        aria-pressed="false"
    >

        <!-- IKON MATA TERBUKA -->
        <svg
            class="password-icon icon-eye"
            viewBox="0 0 24 24"
            width="20"
            height="20"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>

        <!-- IKON MATA TERTUTUP -->
        <svg
            class="password-icon icon-eye-off"
            viewBox="0 0 24 24"
            width="20"
            height="20"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M10.7 5.1A11.8 11.8 0 0 1 12 5c7 0 10 7 10 7a17 17 0 0 1-2 3"/>
            <path d="M6.5 6.5C3.5 8.5 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5.5-1.5"/>
            <path d="M10 10a2.8 2.8 0 0 0 4 4"/>
            <line x1="2" y1="2" x2="22" y2="22"/>
        </svg>

    </button>

</div>


                <button type="submit" class="login-button">
                    Login
                </button>

            </form>

        </div>

        <!-- FOOTER -->
        <div class="login-footer">
            SpareTrack • Warehouse Management System
        </div>

    </div>

    <script src="assets/js/login.js"></script>

</body>

</html>
