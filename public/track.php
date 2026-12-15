<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
auth_start_session();

$ticketCode = '';
$complaint = null;
$responses = [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codeInput = $_POST['ticket_code'] ?? null;
    $csrfInput = $_POST['csrf_token'] ?? null;
    $ticketCode = is_string($codeInput) ? strtoupper(trim($codeInput)) : '';

    if (!auth_valid_csrf_token(is_string($csrfInput) ? $csrfInput : null)) {
        $error = 'Refresh the page and try again.';
    } elseif (!preg_match('/^[A-F0-9]{20}$/', $ticketCode)) {
        $error = 'Enter a valid 20-character ticket code.';
    } else {
        try {
            $pdo = require __DIR__ . '/../config/database.php';
            $statement = $pdo->prepare(
                'SELECT c.id, c.ticket_code, c.type, c.title, c.message, c.status, c.created_at, cat.name AS category_name '
                . 'FROM complaints c INNER JOIN categories cat ON cat.id = c.category_id '
                . 'WHERE c.ticket_code = :ticket_code LIMIT 1'
            );
            $statement->execute(['ticket_code' => $ticketCode]);
            $complaint = $statement->fetch() ?: null;

            if ($complaint !== null) {
                $responseQuery = $pdo->prepare(
                    'SELECT message, created_at FROM responses WHERE complaint_id = :complaint_id '
                    . 'ORDER BY created_at, id'
                );
                $responseQuery->execute(['complaint_id' => $complaint['id']]);
                $responses = $responseQuery->fetchAll();
            } else {
                $error = 'No ticket was found. Check the code and try again.';
            }
        } catch (Throwable $exception) {
            error_log('LaporWarkop ticket lookup failed: ' . $exception->getMessage());
            $complaint = null;
            $error = 'Ticket tracking is temporarily unavailable. Please try again shortly.';
        }
    }
}

$csrfToken = auth_csrf_token();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Track a ticket | LaporWarkop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container py-4 py-md-5">
    <div class="row justify-content-center"><div class="col-12 col-md-9 col-lg-7">
        <header class="mb-4"><h1 class="h2">Track your ticket</h1><p class="text-secondary">Enter the code you received after submitting feedback.</p></header>
        <form method="post" action="track.php" class="card card-body border-0 shadow-sm mb-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-label" for="ticket_code">Ticket code</label>
            <div class="input-group"><input class="form-control font-monospace" id="ticket_code" name="ticket_code" type="text" maxlength="20" minlength="20" pattern="[A-Fa-f0-9]{20}" required value="<?= htmlspecialchars($ticketCode, ENT_QUOTES, 'UTF-8') ?>"><button class="btn btn-primary" type="submit">Track</button></div>
            <?php if ($error !== null): ?><div class="alert alert-warning mt-3 mb-0" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        </form>

        <?php if ($complaint !== null): ?>
            <section class="card border-0 shadow-sm mb-3" aria-labelledby="ticket-title">
                <div class="card-body">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-2 mb-3"><div><p class="small text-secondary mb-1">Ticket <?= htmlspecialchars($complaint['ticket_code'], ENT_QUOTES, 'UTF-8') ?></p><h2 id="ticket-title" class="h4 mb-0"><?= htmlspecialchars($complaint['title'], ENT_QUOTES, 'UTF-8') ?></h2></div><span class="badge align-self-start <?= $complaint['status'] === 'menunggu' ? 'text-bg-danger' : ($complaint['status'] === 'diproses' ? 'text-bg-warning' : 'text-bg-success') ?>"><?= htmlspecialchars(ucfirst($complaint['status']), ENT_QUOTES, 'UTF-8') ?></span></div>
                    <dl class="row mb-0">
                        <dt class="col-5 col-sm-4">Category</dt><dd class="col-7 col-sm-8"><?= htmlspecialchars($complaint['category_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-5 col-sm-4">Submitted</dt><dd class="col-7 col-sm-8"><?= htmlspecialchars($complaint['created_at'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-5 col-sm-4">Type</dt><dd class="col-7 col-sm-8"><?= htmlspecialchars(ucfirst($complaint['type']), ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt class="col-5 col-sm-4">Description</dt><dd class="col-7 col-sm-8 text-break"><?= nl2br(htmlspecialchars($complaint['message'], ENT_QUOTES, 'UTF-8')) ?></dd>
                    </dl>
                </div>
            </section>
            <section aria-labelledby="public-responses-title"><h2 id="public-responses-title" class="h5">Responses</h2>
                <?php if ($responses === []): ?><p class="text-secondary">There are no responses yet.</p><?php endif; ?>
                <?php foreach ($responses as $response): ?><article class="card border-0 shadow-sm mb-2"><div class="card-body"><p class="mb-2 text-break"><?= nl2br(htmlspecialchars($response['message'], ENT_QUOTES, 'UTF-8')) ?></p><time class="small text-secondary"><?= htmlspecialchars($response['created_at'], ENT_QUOTES, 'UTF-8') ?></time></div></article><?php endforeach; ?>
            </section>
        <?php endif; ?>
        <p class="mt-4 mb-0"><a href="submit.php">Submit another complaint or suggestion</a></p>
    </div></div>
</main>
</body>
</html>
