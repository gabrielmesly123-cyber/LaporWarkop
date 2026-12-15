<?php
declare(strict_types=1);

function complaint_categories(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
}

function complaint_validate_input(PDO $pdo, array $input, bool $includeStatus): array
{
    $getString = static function (string $key) use ($input): string {
        return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
    };

    $type = $getString('type');
    $categoryValue = $getString('category_id');
    $title = $getString('title');
    $message = $getString('message');
    $status = $getString('status');
    $categoryId = filter_var($categoryValue, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    $errors = [];

    if (!in_array($type, ['complaint', 'suggestion'], true)) {
        $errors['type'] = 'Choose complaint or suggestion.';
    }
    if ($categoryId === false) {
        $errors['category_id'] = 'Choose a valid category.';
    } else {
        $categoryQuery = $pdo->prepare('SELECT id FROM categories WHERE id = :id');
        $categoryQuery->execute(['id' => $categoryId]);
        if (!$categoryQuery->fetch()) {
            $errors['category_id'] = 'Choose a valid category.';
        }
    }
    if ($title === '' || mb_strlen($title) > 120) {
        $errors['title'] = 'Enter a title of up to 120 characters.';
    }
    if ($message === '' || mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
        $errors['message'] = 'Enter a description between 10 and 5,000 characters.';
    }
    if ($includeStatus && !in_array($status, ['menunggu', 'diproses', 'selesai'], true)) {
        $errors['status'] = 'Choose a valid status.';
    }

    return [[
        'type' => $type,
        'category_id' => $categoryId === false ? null : $categoryId,
        'title' => $title,
        'message' => $message,
        'status' => $status,
    ], $errors];
}

function complaint_ticket_code(): string
{
    return strtoupper(bin2hex(random_bytes(10)));
}
