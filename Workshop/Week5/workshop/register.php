<?php
require_once 'session_config.php';
require_once 'connect.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE username = ?"
    );

    $stmt->execute([$username]);

    if ($username === '' || $password === '') {

        $message = "Please complete both fields.";

    } elseif ($stmt->fetch()) {

        $message = "Username already exists!";

    } else {

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare(
            "INSERT INTO users (username, password) VALUES (?, ?)"
        );

        $stmt->execute([$username, $hashedPassword]);

        header("Location: login.php?registered=1");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | ARTELIER</title>

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700;800&family=Permanent+Marker&display=swap" rel="stylesheet">
</head>

<body class="auth-page">

<main class="auth-layout">

    <section class="auth-art-panel register-art-panel">

        <a href="login.php" class="auth-logo">
            ARTELIER<span>®</span>
        </a>

        <div class="auth-art-copy">

            <p class="eyebrow">
                START SOMETHING / VOL. 01
            </p>

            <h1>
                YOUR IDEAS<br>
                NEED A<br>
                <span>SPACE.</span>
            </h1>

            <p>
                A place to learn, experiment and let
                your creativity grow.
            </p>

        </div>

        <div class="auth-art-sticker">
            MAKE<br>IT YOURS.
        </div>

        <p class="auth-art-caption">
            FIG. 02 — EVERY ARTIST STARTS SOMEWHERE.
        </p>

    </section>

    <section class="auth-form-panel">

        <div class="auth-form-wrap">

            <p class="eyebrow">
                JOIN THE STUDIO / 02
            </p>

            <h2>
                Create your<br>account.
            </h2>

            <p class="auth-intro">
                Set up your account and start making things.
            </p>

            <?php if ($message !== ''): ?>

                <p class="auth-error" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                </p>

            <?php endif; ?>

            <form method="POST" class="auth-form">

                <div class="form-field">

                    <label for="username">
                        Choose a username
                    </label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        autocomplete="username"
                        required
                    >

                </div>

                <div class="form-field">

                    <label for="password">
                        Create a password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        required
                    >

                </div>

                <button type="submit" class="auth-submit">
                    CREATE ACCOUNT <span>↗</span>
                </button>

            </form>

            <p class="auth-switch">
                Already have an account?
                <a href="login.php">Log in</a>
            </p>

        </div>

    </section>

</main>

</body>
</html>