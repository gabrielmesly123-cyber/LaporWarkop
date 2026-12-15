<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
require_once __DIR__ . '/../app/Services/ComplaintManagement.php';
auth_require_login();
$pdo = require __DIR__ . '/../config/database.php';
$categories = complaint_categories($pdo);

$queryValue = $_GET['q'] ?? '';
$search = is_string($queryValue) ? trim($queryValue) : '';
$statusValue = $_GET['status'] ?? '';
$status = is_string($statusValue) ? $statusValue : '';
$categoryValue = $_GET['category_id'] ?? '';
$categoryFilter = is_string($categoryValue) ? $categoryValue : '';
$errors = [];

if (strlen($search) > 100) {
    $search = substr($search, 0, 100);
    $errors[] = 'Search is limited to 100 characters.';
}
if ($status !== '' && !in_array($status, ['menunggu', 'diproses', 'selesai'], true)) {
    $status = '';
    $errors[] = 'The selected status filter was invalid.';
}
$categoryId = null;
if ($categoryFilter !== '') {
    $parsedCategoryId = filter_var($categoryFilter, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($parsedCategoryId === false) {
        $errors[] = 'The selected category filter was invalid.';
        $categoryFilter = '';
    } else {
        $categoryId = $parsedCategoryId;
    }
}

$where = [];
$parameters = [];
if ($search !== '') {
    $where[] = '(c.ticket_code LIKE :ticket_code OR c.title LIKE :title OR c.message LIKE :message)';
    $term = '%' . $search . '%';
    $parameters['ticket_code'] = $term;
    $parameters['title'] = $term;
    $parameters['message'] = $term;
}
if ($status !== '') {
    $where[] = 'c.status = :status';
    $parameters['status'] = $status;
}
if ($categoryId !== null) {
    $where[] = 'c.category_id = :category_id';
    $parameters['category_id'] = $categoryId;
}

$sql = 'SELECT c.id, c.ticket_code, c.type, c.title, c.status, c.created_at, cat.name AS category_name '
    . 'FROM complaints c INNER JOIN categories cat ON cat.id = c.category_id';
if ($where !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.created_at DESC, c.id DESC';
$statement = $pdo->prepare($sql);
$statement->execute($parameters);
$complaints = $statement->fetchAll();

$pageTitle = 'Complaint management';
require __DIR__ . '/../app/Views/partials/management-header.php';
?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div><h1 class="h3 mb-1">Complaints</h1><p class="text-secondary mb-0">Search and manage customer submissions.</p></div>
    <a class="btn btn-primary" href="complaint-create.php">Create complaint</a>
</div>

<?php if (isset($_GET['created'])): ?><div class="alert alert-success" role="status">Complaint created.</div><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><div class="alert alert-success" role="status">Complaint updated.</div><?php endif; ?>
<?php if (isset($_GET['deleted'])): ?><div class="alert alert-success" role="status">Complaint deleted.</div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert-warning" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endforeach; ?>

<form class="card card-body border-0 shadow-sm mb-3" method="get" action="complaints.php">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-5">
            <label class="form-label" for="q">Search ticket, title, or description</label>
            <input class="form-control" id="q" name="q" type="search" maxlength="100" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-6 col-lg-3">
            <label class="form-label" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryFilter === (string) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach (['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $status === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-lg-2 d-flex gap-2">
            <button class="btn btn-outline-primary flex-grow-1" type="submit">Search</button>
            <a class="btn btn-outline-secondary" href="complaints.php">Clear</a>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th scope="col">Ticket</th><th scope="col">Title</th><th scope="col">Type</th><th scope="col">Category</th><th scope="col">Status</th><th scope="col">Submitted</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($complaints as $complaint): ?>
                    <tr>
                        <td class="font-monospace text-nowrap"><?= htmlspecialchars($complaint['ticket_code'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($complaint['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(ucfirst($complaint['type']), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($complaint['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="badge <?= $complaint['status'] === 'menunggu' ? 'text-bg-danger' : ($complaint['status'] === 'diproses' ? 'text-bg-warning' : 'text-bg-success') ?>"><?= htmlspecialchars(ucfirst($complaint['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td class="text-nowrap"><?= htmlspecialchars($complaint['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="complaint-detail.php?id=<?= (int) $complaint['id'] ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($complaints === []): ?><tr><td colspan="7" class="text-center text-secondary py-4">No complaints found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<p class="small text-secondary mt-2 mb-0"><?= count($complaints) ?> record(s)</p>
<?php require __DIR__ . '/../app/Views/partials/management-footer.php'; ?>
