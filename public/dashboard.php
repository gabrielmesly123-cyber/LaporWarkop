<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
$user = auth_require_login();
$pdo = require __DIR__ . '/../config/database.php';

$counts = ['menunggu' => 0, 'diproses' => 0, 'selesai' => 0];
$countQuery = $pdo->query('SELECT status, COUNT(*) AS total FROM complaints GROUP BY status');
foreach ($countQuery->fetchAll() as $row) {
    if (array_key_exists($row['status'], $counts)) {
        $counts[$row['status']] = (int) $row['total'];
    }
}
$total = array_sum($counts);

$recentQuery = $pdo->query(
    'SELECT c.id, c.ticket_code, c.title, c.status, c.created_at, cat.name AS category_name '
    . 'FROM complaints c INNER JOIN categories cat ON cat.id = c.category_id '
    . 'ORDER BY c.created_at DESC, c.id DESC LIMIT 8'
);
$recentComplaints = $recentQuery->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/../app/Views/partials/management-header.php';
?>
<div class="mb-4">
    <h1 class="h3 mb-1">Dashboard</h1>
    <p class="text-secondary mb-0">Signed in as <?= htmlspecialchars($user['username'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>).</p>
</div>

<section aria-label="Complaint statistics" class="row g-3 mb-4">
    <?php foreach ([
        'Total complaints' => $total,
        'Menunggu' => $counts['menunggu'],
        'Diproses' => $counts['diproses'],
        'Selesai' => $counts['selesai'],
    ] as $label => $value): ?>
        <div class="col-6 col-xl-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><p class="text-secondary mb-2"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></p><p class="display-6 fw-semibold mb-0"><?= (int) $value ?></p></div></div></div>
    <?php endforeach; ?>
</section>

<section aria-labelledby="recent-title" class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-3">
        <h2 id="recent-title" class="h5 mb-0">Recent complaints</h2>
        <a href="complaints.php" class="btn btn-sm btn-outline-primary">View all</a>
    </div>
    <div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th scope="col">Ticket</th><th scope="col">Title</th><th scope="col">Category</th><th scope="col">Status</th><th scope="col">Submitted</th><th scope="col"><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            <?php foreach ($recentComplaints as $complaint): ?>
                <tr>
                    <td class="font-monospace text-nowrap"><?= htmlspecialchars($complaint['ticket_code'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($complaint['title'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($complaint['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="badge <?= $complaint['status'] === 'menunggu' ? 'text-bg-danger' : ($complaint['status'] === 'diproses' ? 'text-bg-warning' : 'text-bg-success') ?>"><?= htmlspecialchars(ucfirst($complaint['status']), ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td class="text-nowrap"><?= htmlspecialchars($complaint['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="complaint-detail.php?id=<?= (int) $complaint['id'] ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($recentComplaints === []): ?><tr><td colspan="6" class="text-center text-secondary py-4">No complaints have been submitted.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div></div>
</section>
<?php require __DIR__ . '/../app/Views/partials/management-footer.php'; ?>
