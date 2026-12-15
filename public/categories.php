<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
auth_require_login();
$pdo = require __DIR__ . '/../config/database.php';

$editInput = $_GET['edit'] ?? null;
$editId = is_string($editInput) ? filter_var($editInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
if ($editId === false && $editInput !== null) {
    http_response_code(400);
    exit('Invalid category ID.');
}

$editing = null;
if ($editId !== false && $editId !== null) {
    $find = $pdo->prepare('SELECT id, name FROM categories WHERE id = :id');
    $find->execute(['id' => $editId]);
    $editing = $find->fetch();
    if (!$editing) {
        http_response_code(404);
        exit('Category not found.');
    }
}

$name = $editing['name'] ?? '';
$formError = null;
$fieldError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfInput = $_POST['csrf_token'] ?? null;
    $actionInput = $_POST['action'] ?? null;
    $nameInput = $_POST['name'] ?? null;
    $name = is_string($nameInput) ? trim($nameInput) : '';
    $idInput = $_POST['id'] ?? null;
    $postedId = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

    if (!auth_valid_csrf_token(is_string($csrfInput) ? $csrfInput : null)) {
        $formError = 'Your session expired. Refresh the page and try again.';
    } elseif (!is_string($actionInput) || !in_array($actionInput, ['create', 'update'], true)) {
        $formError = 'Invalid category action.';
    } elseif ($actionInput === 'update' && $postedId === false) {
        $formError = 'Invalid category ID.';
    } elseif ($name === '' || mb_strlen($name) > 80) {
        $fieldError = 'Enter a category name of up to 80 characters.';
    } else {
        try {
            if ($actionInput === 'create') {
                $save = $pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
                $save->execute(['name' => $name]);
                header('Location: categories.php?created=1');
                exit;
            }

            $save = $pdo->prepare('UPDATE categories SET name = :name WHERE id = :id');
            $save->execute(['name' => $name, 'id' => $postedId]);
            if ($save->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT id FROM categories WHERE id = :id');
                $exists->execute(['id' => $postedId]);
                if (!$exists->fetch()) {
                    http_response_code(404);
                    exit('Category not found.');
                }
            }
            header('Location: categories.php?updated=1');
            exit;
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $formError = 'That category name already exists or is still in use.';
            } else {
                error_log('LaporWarkop category save failed: ' . $exception->getMessage());
                $formError = 'The category could not be saved. Please try again.';
            }
        } catch (Throwable $exception) {
            error_log('LaporWarkop category save failed: ' . $exception->getMessage());
            $formError = 'The category could not be saved. Please try again.';
        }
    }
}

$listQuery = $pdo->query(
    'SELECT cat.id, cat.name, cat.created_at, '
    . '(SELECT COUNT(*) FROM complaints c WHERE c.category_id = cat.id) AS complaint_count '
    . 'FROM categories cat ORDER BY cat.name'
);
$categories = $listQuery->fetchAll();
$csrfToken = auth_csrf_token();
$pageTitle = 'Category management';
require __DIR__ . '/../app/Views/partials/management-header.php';
?>
<div class="mb-4"><h1 class="h3 mb-1">Categories</h1><p class="text-secondary mb-0">Create and maintain complaint categories.</p></div>
<?php if (isset($_GET['created'])): ?><div class="alert alert-success" role="status">Category created.</div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="alert alert-success" role="status">Category updated.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-success" role="status">Category deleted.</div><?php endif; ?>
<?php if (isset($_GET['in_use'])): ?><div class="alert alert-warning" role="alert">Categories assigned to complaints cannot be deleted.</div><?php endif; ?>
<?php if ($formError !== null): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($formError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-lg-4">
        <form method="post" action="categories.php<?= $editing ? '?edit=' . (int) $editing['id'] : '' ?>" class="card card-body border-0 shadow-sm">
            <h2 class="h5"><?= $editing ? 'Edit category' : 'Create category' ?></h2>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
            <label class="form-label" for="name">Category name</label>
            <input class="form-control<?= $fieldError ? ' is-invalid' : '' ?>" id="name" name="name" type="text" maxlength="80" required value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($fieldError): ?><div class="invalid-feedback"><?= htmlspecialchars($fieldError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <div class="d-flex gap-2 mt-3"><button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Create category' ?></button><?php if ($editing): ?><a class="btn btn-outline-secondary" href="categories.php">Cancel</a><?php endif; ?></div>
        </form>
    </div>
    <div class="col-12 col-lg-8">
        <div class="card border-0 shadow-sm"><div class="card-body p-0"><div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th scope="col">Category</th><th scope="col">Complaints</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr><td><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></td><td><?= (int) $category['complaint_count'] ?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="categories.php?edit=<?= (int) $category['id'] ?>">Edit</a>
                        <form method="post" action="category-delete.php" class="d-inline" onsubmit="return confirm('Delete this category? Only unused categories can be deleted.');"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="id" value="<?= (int) $category['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                    </td></tr>
                <?php endforeach; ?>
                <?php if ($categories === []): ?><tr><td colspan="3" class="text-center text-secondary py-4">No categories yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div></div></div>
    </div>
</div>
<?php require __DIR__ . '/../app/Views/partials/management-footer.php'; ?>
