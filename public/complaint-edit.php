<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
require_once __DIR__ . '/../app/Services/ComplaintManagement.php';
auth_require_login();
$pdo = require __DIR__ . '/../config/database.php';
$idInput = $_GET['id'] ?? $_POST['id'] ?? null;
$id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
if ($id === false) {
    http_response_code(404);
    exit('Complaint not found.');
}

$find = $pdo->prepare('SELECT * FROM complaints WHERE id = :id LIMIT 1');
$find->execute(['id' => $id]);
$complaint = $find->fetch();
if (!$complaint) {
    http_response_code(404);
    exit('Complaint not found.');
}

$categories = complaint_categories($pdo);
$values = [
    'type' => $complaint['type'],
    'category_id' => (string) $complaint['category_id'],
    'title' => $complaint['title'],
    'message' => $complaint['message'],
    'status' => $complaint['status'],
];
$errors = [];
$formError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfInput = $_POST['csrf_token'] ?? null;
    if (!auth_valid_csrf_token(is_string($csrfInput) ? $csrfInput : null)) {
        $formError = 'Your session expired. Refresh the page and try again.';
    }
    [$values, $errors] = complaint_validate_input($pdo, $_POST, true);

    if ($formError === null && $errors === []) {
        try {
            $update = $pdo->prepare(
                'UPDATE complaints SET type = :type, category_id = :category_id, title = :title, '
                . 'message = :message, status = :status WHERE id = :id'
            );
            $update->execute([
                'type' => $values['type'],
                'category_id' => $values['category_id'],
                'title' => $values['title'],
                'message' => $values['message'],
                'status' => $values['status'],
                'id' => $id,
            ]);
            header('Location: complaints.php?updated=1');
            exit;
        } catch (Throwable $exception) {
            error_log('LaporWarkop complaint update failed: ' . $exception->getMessage());
            $formError = 'The complaint could not be updated. Please try again.';
        }
    }
}

$csrfToken = auth_csrf_token();
$pageTitle = 'Edit complaint';
require __DIR__ . '/../app/Views/partials/management-header.php';
?>
<div class="row justify-content-center"><div class="col-12 col-lg-8">
    <h1 class="h3 mb-3">Edit complaint</h1>
    <?php if ($formError !== null): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post" action="complaint-edit.php" class="card border-0 shadow-sm" novalidate>
        <div class="card-body p-3 p-sm-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="id" value="<?= (int) $id ?>">
            <div class="mb-3"><label class="form-label" for="type">Type</label><select class="form-select<?= isset($errors['type']) ? ' is-invalid' : '' ?>" id="type" name="type"><option value="complaint" <?= $values['type'] === 'complaint' ? 'selected' : '' ?>>Complaint</option><option value="suggestion" <?= $values['type'] === 'suggestion' ? 'selected' : '' ?>>Suggestion</option></select><?php if (isset($errors['type'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['type'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></div>
            <div class="mb-3"><label class="form-label" for="category_id">Category</label><select class="form-select<?= isset($errors['category_id']) ? ' is-invalid' : '' ?>" id="category_id" name="category_id"><option value="">Choose a category</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (string) $values['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select><?php if (isset($errors['category_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['category_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></div>
            <div class="mb-3"><label class="form-label" for="title">Title</label><input class="form-control<?= isset($errors['title']) ? ' is-invalid' : '' ?>" id="title" name="title" maxlength="120" value="<?= htmlspecialchars($values['title'], ENT_QUOTES, 'UTF-8') ?>"><?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['title'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></div>
            <div class="mb-3"><label class="form-label" for="message">Description</label><textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" id="message" name="message" rows="6" maxlength="5000"><?= htmlspecialchars($values['message'], ENT_QUOTES, 'UTF-8') ?></textarea><?php if (isset($errors['message'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></div>
            <div class="mb-4"><label class="form-label" for="status">Status</label><select class="form-select<?= isset($errors['status']) ? ' is-invalid' : '' ?>" id="status" name="status"><?php foreach (['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $value => $label): ?><option value="<?= $value ?>" <?= $values['status'] === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select><?php if (isset($errors['status'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['status'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></div>
            <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">Save changes</button><a class="btn btn-outline-secondary" href="complaint-detail.php?id=<?= (int) $id ?>">Cancel</a></div>
        </div>
    </form>
</div></div>
<?php require __DIR__ . '/../app/Views/partials/management-footer.php'; ?>
