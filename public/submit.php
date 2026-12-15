<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
auth_start_session();

$errors = [];
$old = ['type' => 'complaint', 'category_id' => '', 'title' => '', 'message' => ''];
$categories = [];
$databaseError = false;

try {
    $pdo = require __DIR__ . '/../config/database.php';
    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
} catch (Throwable $exception) {
    error_log('LaporWarkop submission page database error: ' . $exception->getMessage());
    $databaseError = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $typeInput = $_POST['type'] ?? null;
    $categoryInput = $_POST['category_id'] ?? null;
    $titleInput = $_POST['title'] ?? null;
    $messageInput = $_POST['message'] ?? null;
    $csrfInput = $_POST['csrf_token'] ?? null;
    $old['type'] = is_string($typeInput) ? $typeInput : '';
    $old['category_id'] = is_string($categoryInput) ? $categoryInput : '';
    $old['title'] = is_string($titleInput) ? trim($titleInput) : '';
    $old['message'] = is_string($messageInput) ? trim($messageInput) : '';
    $csrfToken = is_string($csrfInput) ? $csrfInput : null;

    if (!auth_valid_csrf_token($csrfToken)) {
        $errors['form'] = 'Your form session expired. Refresh the page and try again.';
    }
    if (!in_array($old['type'], ['complaint', 'suggestion'], true)) {
        $errors['type'] = 'Choose complaint or suggestion.';
    }
    $categoryId = filter_var($old['category_id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $availableCategoryIds = array_map('intval', array_column($categories, 'id'));
    if ($categoryId === false || !in_array($categoryId, $availableCategoryIds, true)) {
        $errors['category_id'] = 'Choose a valid category.';
    }
    if ($old['title'] === '' || mb_strlen($old['title']) > 120) {
        $errors['title'] = 'Enter a title of up to 120 characters.';
    }
    if ($old['message'] === '' || mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 5000) {
        $errors['message'] = 'Enter a description between 10 and 5,000 characters.';
    }
    if ($databaseError) {
        $errors['form'] = 'Submissions are temporarily unavailable. Please try again shortly.';
    }

    if ($errors === []) {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO complaints (ticket_code, type, category_id, title, message) '
                . 'VALUES (:ticket_code, :type, :category_id, :title, :message)'
            );

            for ($attempt = 0; $attempt < 3; $attempt++) {
                $ticketCode = strtoupper(bin2hex(random_bytes(10)));
                try {
                    $insert->execute([
                        'ticket_code' => $ticketCode,
                        'type' => $old['type'],
                        'category_id' => $categoryId,
                        'title' => $old['title'],
                        'message' => $old['message'],
                    ]);
                    $_SESSION['submission_ticket_code'] = $ticketCode;
                    header('Location: submitted.php');
                    exit;
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000' || $attempt === 2) {
                        throw $exception;
                    }
                }
            }
        } catch (Throwable $exception) {
            error_log('LaporWarkop complaint submission failed: ' . $exception->getMessage());
            $errors['form'] = 'We could not save your submission. Please try again shortly.';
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
    <title>Send feedback | LaporWarkop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="assets/js/submission-form.js" defer></script>
</head>
<body class="bg-light">
<main class="container py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-9 col-lg-7 col-xl-6">
            <header class="mb-4">
                <h1 class="h2">LaporWarkop</h1>
                <p class="text-secondary mb-0">Share a complaint or suggestion. No account is needed.</p>
            </header>

            <?php if (isset($errors['form'])): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($databaseError || $categories === []): ?>
                <div class="alert alert-warning" role="alert">The submission form is temporarily unavailable. Please try again later.</div>
            <?php else: ?>
                <form class="card border-0 shadow-sm" method="post" action="submit.php" id="submission-form" novalidate>
                    <div class="card-body p-3 p-sm-4">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">What would you like to send?</legend>
                            <div class="d-flex flex-column flex-sm-row gap-3">
                                <?php foreach (['complaint' => 'Complaint', 'suggestion' => 'Suggestion'] as $value => $label): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="type" id="type-<?= $value ?>"
                                               value="<?= $value ?>" required <?= $old['type'] === $value ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="type-<?= $value ?>"><?= $label ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (isset($errors['type'])): ?><div class="invalid-feedback d-block"><?= htmlspecialchars($errors['type'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </fieldset>

                        <div class="mb-3">
                            <label class="form-label" for="category_id">Category</label>
                            <select class="form-select<?= isset($errors['category_id']) ? ' is-invalid' : '' ?>" id="category_id" name="category_id" required>
                                <option value="">Choose a category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= $old['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category_id'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['category_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="title">Title</label>
                            <input class="form-control<?= isset($errors['title']) ? ' is-invalid' : '' ?>" id="title" name="title"
                                   type="text" minlength="1" maxlength="120" required value="<?= htmlspecialchars($old['title'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['title'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="message">Description</label>
                            <textarea class="form-control<?= isset($errors['message']) ? ' is-invalid' : '' ?>" id="message" name="message"
                                      rows="6" minlength="10" maxlength="5000" required><?= htmlspecialchars($old['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            <div class="form-text">Please provide at least 10 characters.</div>
                            <?php if (isset($errors['message'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                        </div>

                        <button class="btn btn-primary btn-lg w-100" type="submit">Submit feedback</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</main>
</body>
</html>
