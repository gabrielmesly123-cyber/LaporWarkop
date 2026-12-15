<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
$currentUser = auth_require_login();
$pdo = require __DIR__ . '/../config/database.php';
$idInput = $_GET['id'] ?? null;
$id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
if ($id === false) {
    http_response_code(404);
    exit('Complaint not found.');
}

$statement = $pdo->prepare(
    'SELECT c.*, cat.name AS category_name FROM complaints c '
    . 'INNER JOIN categories cat ON cat.id = c.category_id WHERE c.id = :id LIMIT 1'
);
$statement->execute(['id' => $id]);
$complaint = $statement->fetch();
if (!$complaint) {
    http_response_code(404);
    exit('Complaint not found.');
}

$formError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfInput = $_POST['csrf_token'] ?? null;
    $actionInput = $_POST['action'] ?? null;
    if (!auth_valid_csrf_token(is_string($csrfInput) ? $csrfInput : null)) {
        $formError = 'Your session expired. Refresh the page and try again.';
    } elseif (!is_string($actionInput)) {
        $formError = 'Choose a valid action.';
    } elseif ($actionInput === 'status') {
        $statusInput = $_POST['status'] ?? null;
        $allowedStatuses = ['menunggu', 'diproses', 'selesai'];
        if (!is_string($statusInput) || !in_array($statusInput, $allowedStatuses, true)) {
            $formError = 'Choose a valid status.';
        } else {
            try {
                $update = $pdo->prepare('UPDATE complaints SET status = :status WHERE id = :id');
                $update->execute(['status' => $statusInput, 'id' => $id]);
                header('Location: complaint-detail.php?id=' . $id . '&status_updated=1');
                exit;
            } catch (Throwable $exception) {
                error_log('LaporWarkop status update failed: ' . $exception->getMessage());
                $formError = 'The status could not be updated. Please try again.';
            }
        }
    } elseif ($actionInput === 'response') {
        $messageInput = $_POST['message'] ?? null;
        $responseMessage = is_string($messageInput) ? trim($messageInput) : '';
        if ($responseMessage === '' || mb_strlen($responseMessage) > 2000) {
            $formError = 'Enter a response of up to 2,000 characters.';
        } else {
            try {
                $insert = $pdo->prepare(
                    'INSERT INTO responses (complaint_id, user_id, message) '
                    . 'VALUES (:complaint_id, :user_id, :message)'
                );
                $insert->execute([
                    'complaint_id' => $id,
                    'user_id' => $currentUser['id'],
                    'message' => $responseMessage,
                ]);
                header('Location: complaint-detail.php?id=' . $id . '&response_added=1');
                exit;
            } catch (Throwable $exception) {
                error_log('LaporWarkop response creation failed: ' . $exception->getMessage());
                $formError = 'The response could not be saved. Please try again.';
            }
        }
    } else {
        $formError = 'Choose a valid action.';
    }
}

$responsesQuery = $pdo->prepare(
    'SELECT r.message, r.created_at FROM responses r '
    . 'WHERE r.complaint_id = :id ORDER BY r.created_at, r.id'
);
$responsesQuery->execute(['id' => $id]);
$responses = $responsesQuery->fetchAll();
$pageTitle = 'Complaint detail';
require __DIR__ . '/../app/Views/partials/management-header.php';
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div><h1 class="h3 mb-1"><?= htmlspecialchars($complaint['title'], ENT_QUOTES, 'UTF-8') ?></h1><div class="font-monospace text-secondary"><?= htmlspecialchars($complaint['ticket_code'], ENT_QUOTES, 'UTF-8') ?></div></div>
    <div class="d-flex flex-wrap gap-2"><a class="btn btn-primary" href="complaint-edit.php?id=<?= (int) $complaint['id'] ?>">Edit</a><a class="btn btn-outline-secondary" href="complaints.php">Back</a>
        <form method="post" action="complaint-delete.php" class="m-0" onsubmit="return confirm('Permanently delete this complaint and its responses?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int) $complaint['id'] ?>">
            <button class="btn btn-outline-danger" type="submit">Delete</button>
        </form>
    </div>
</div>
<?php if ($formError !== null): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if (isset($_GET['status_updated'])): ?><div class="alert alert-success" role="status">Status updated.</div><?php endif; ?>
<?php if (isset($_GET['response_added'])): ?><div class="alert alert-success" role="status">Response added.</div><?php endif; ?>

<div class="card border-0 shadow-sm mb-4"><div class="card-body">
    <dl class="row mb-0">
        <dt class="col-sm-3">Type</dt><dd class="col-sm-9"><?= htmlspecialchars(ucfirst($complaint['type']), ENT_QUOTES, 'UTF-8') ?></dd>
        <dt class="col-sm-3">Category</dt><dd class="col-sm-9"><?= htmlspecialchars($complaint['category_name'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><span class="badge <?= $complaint['status'] === 'menunggu' ? 'text-bg-danger' : ($complaint['status'] === 'diproses' ? 'text-bg-warning' : 'text-bg-success') ?>"><?= htmlspecialchars(ucfirst($complaint['status']), ENT_QUOTES, 'UTF-8') ?></span></dd>
        <dt class="col-sm-3">Submitted</dt><dd class="col-sm-9"><?= htmlspecialchars($complaint['created_at'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt class="col-sm-3">Description</dt><dd class="col-sm-9 text-break"><?= nl2br(htmlspecialchars($complaint['message'], ENT_QUOTES, 'UTF-8')) ?></dd>
    </dl>
</div></div>

<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
        <form method="post" action="complaint-detail.php?id=<?= (int) $id ?>" class="card card-body border-0 shadow-sm h-100">
            <h2 class="h5">Update status</h2>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="status">
            <label class="form-label" for="status">Status</label>
            <select class="form-select mb-3" id="status" name="status" required>
                <?php foreach (['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $complaint['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-primary mt-auto" type="submit">Save status</button>
        </form>
    </div>
    <div class="col-12 col-lg-7">
        <form method="post" action="complaint-detail.php?id=<?= (int) $id ?>" class="card card-body border-0 shadow-sm h-100">
            <h2 class="h5">Add response</h2>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="response">
            <label class="form-label" for="response-message">Customer-visible response</label>
            <textarea class="form-control mb-3" id="response-message" name="message" rows="3" maxlength="2000" required></textarea>
            <button class="btn btn-primary mt-auto" type="submit">Send response</button>
        </form>
    </div>
</div>

<section aria-labelledby="responses-title"><h2 id="responses-title" class="h5">Response history</h2>
    <?php if ($responses === []): ?><p class="text-secondary">No responses yet.</p><?php endif; ?>
    <?php foreach ($responses as $response): ?><div class="card border-0 shadow-sm mb-2"><div class="card-body"><p class="mb-2 text-break"><?= nl2br(htmlspecialchars($response['message'], ENT_QUOTES, 'UTF-8')) ?></p><div class="small text-secondary"><?= htmlspecialchars($response['created_at'], ENT_QUOTES, 'UTF-8') ?></div></div></div><?php endforeach; ?>
</section>
<?php require __DIR__ . '/../app/Views/partials/management-footer.php'; ?>
