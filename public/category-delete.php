<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';
auth_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: categories.php');
    exit;
}

$csrfInput = $_POST['csrf_token'] ?? null;
if (!auth_valid_csrf_token(is_string($csrfInput) ? $csrfInput : null)) {
    http_response_code(400);
    exit('Invalid request. Refresh and try again.');
}
$idInput = $_POST['id'] ?? null;
$id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
if ($id === false) {
    http_response_code(400);
    exit('Invalid category ID.');
}

$pdo = require __DIR__ . '/../config/database.php';
try {
    $delete = $pdo->prepare('DELETE FROM categories WHERE id = :id');
    $delete->execute(['id' => $id]);
    if ($delete->rowCount() === 0) {
        http_response_code(404);
        exit('Category not found.');
    }
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        header('Location: categories.php?in_use=1');
        exit;
    }
    error_log('LaporWarkop category delete failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('The category could not be deleted. Please try again.');
}

header('Location: categories.php?deleted=1');
exit;
