<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
auth_start_session();
$ticketCode = $_SESSION['submission_ticket_code'] ?? null;
unset($_SESSION['submission_ticket_code']);
$csrfToken = auth_csrf_token();

if (!is_string($ticketCode) || !preg_match('/^[A-F0-9]{20}$/', $ticketCode)) {
    header('Location: submit.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Submission received | LaporWarkop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <section class="card border-0 shadow-sm w-100" style="max-width: 34rem">
        <div class="card-body p-4 p-md-5 text-center">
            <div class="text-success mb-2" aria-hidden="true"><span class="fs-1">✓</span></div>
            <h1 class="h3">Thank you for your feedback</h1>
            <p class="text-secondary">Your submission was received. Keep this ticket code to track its status.</p>
            <p class="fs-4 fw-bold font-monospace user-select-all" aria-label="Your ticket code"><?= htmlspecialchars($ticketCode, ENT_QUOTES, 'UTF-8') ?></p>
            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                <form method="post" action="track.php" class="m-0">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="ticket_code" value="<?= htmlspecialchars($ticketCode, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-primary" type="submit">Track this ticket</button>
                </form>
                <a class="btn btn-outline-secondary" href="submit.php">Send another</a>
            </div>
        </div>
    </section>
</main>
</body>
</html>
