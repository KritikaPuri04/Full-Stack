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
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];

        header("Location: index.php");
        exit;

    } else {
        $message = "Incorrect username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | ARTELIER</title>

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700;800&family=Permanent+Marker&display=swap" rel="stylesheet">
</head>

<body class="auth-page">

<main class="auth-layout">

    <section class="auth-art-panel login-art-panel">

        <a href="login.php" class="auth-logo">
            ARTELIER<span>®</span>
        </a>

        <div class="auth-art-copy">

            <p class="eyebrow">
                A CREATIVE SPACE FOR CURIOUS MINDS
            </p>

            <h1>
                MAKE<br>
                ROOM FOR<br>
                <span>IDEAS.</span>
            </h1>

            <p>
                Collect inspiration. Try new things.
                Find your own way of making.
            </p>

        </div>

        <div class="auth-art-sticker">
            KEEP<br>MAKING!
        </div>

        <p class="auth-art-caption">
            FIG. 01 — YOUR CREATIVE SPACE STARTS HERE.
        </p>

    </section>

    <section class="auth-form-panel">

        <div class="auth-form-wrap">

            <p class="eyebrow">
                WELCOME BACK / 01
            </p>

            <h2>
                Good to see<br>you again.
            </h2>

            <p class="auth-intro">
                Log in to continue exploring your creative space.
            </p>

            <?php if ($message !== ''): ?>

                <p class="auth-error" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                </p>

            <?php endif; ?>

            <form method="POST" class="auth-form">

                <div class="form-field">

                    <label for="username">Username</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        autocomplete="username"
                        required
                    >

                </div>

                <div class="form-field">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <button type="submit" class="auth-submit">
                    LOG IN <span>↗</span>
                </button>

            </form>

            <p class="auth-switch">
                Don't have an account?
                <a href="register.php">Create one</a>
            </p>

        </div>

    </section>

</main>

</body>
</html>