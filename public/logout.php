<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/Services/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

auth_start_session();
$csrfToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
if (!auth_valid_csrf_token($csrfToken)) {
    http_response_code(400);
    exit('Invalid request. Refresh and try again.');
}

auth_logout();
header('Location: login.php');
exit;
