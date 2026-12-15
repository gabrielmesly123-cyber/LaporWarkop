<?php
/** @var string $pageTitle */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | LaporWarkop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand bg-white border-bottom">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="dashboard.php">LaporWarkop</a>
        <div class="d-flex flex-wrap align-items-center gap-3 ms-auto">
            <a class="btn btn-link text-decoration-none px-0" href="dashboard.php">Dashboard</a>
            <a class="btn btn-link text-decoration-none px-0" href="complaints.php">Complaints</a>
            <a class="btn btn-link text-decoration-none px-0" href="categories.php">Categories</a>
            <span class="small text-secondary d-none d-sm-inline"><?= htmlspecialchars(auth_current_user()['username'], ENT_QUOTES, 'UTF-8') ?></span>
            <form method="post" action="logout.php" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-outline-secondary btn-sm" type="submit">Log out</button>
            </form>
        </div>
    </div>
</nav>
<main class="container py-4">
