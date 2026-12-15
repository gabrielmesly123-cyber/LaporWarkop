<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';

if (auth_current_user() !== null) {
    header('Location: dashboard.php');
    exit;
}

$error = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrfToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;

    if (!auth_valid_csrf_token($csrfToken)) {
        http_response_code(400);
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter both your username and password.';
    } elseif (strlen($username) > 50 || strlen($password) > 4096) {
        $error = 'Invalid username or password.';
    } else {
        $pdo = require __DIR__ . '/../config/database.php';
        if (auth_attempt_login($pdo, $username, $password)) {
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Invalid username or password.';
    }
}

$csrfToken = auth_csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff login | LaporWarkop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <section class="card shadow-sm border-0 w-100" style="max-width: 26rem" aria-labelledby="login-title">
        <div class="card-body p-4 p-md-5">
            <h1 id="login-title" class="h3 mb-2">LaporWarkop</h1>
            <p class="text-secondary mb-4">Sign in to the staff dashboard.</p>

            <?php if ($error !== null): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control" id="username" name="username" type="text"
                           maxlength="50" autocomplete="username" required autofocus
                           value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password"
                           maxlength="4096" autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Log in</button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
