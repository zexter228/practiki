<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/lifecycle.php';
require __DIR__ . '/../src/history_repo.php';

require_login();

$user      = current_user();
$bugId     = filter_input(INPUT_POST, 'bug_id', FILTER_VALIDATE_INT);
$newStatus = (string)($_POST['new_status'] ?? '');

verify_csrf($_POST['csrf_token'] ?? null);

if (!$bugId) {
    redirect('/bugs.php?err=' . urlencode('Некорректный ID ошибки'));
}

$pdo = db();
$bug = bug_get($pdo, $bugId);
if (!$bug) {
    http_response_code(404);
    exit('Ошибка не найдена');
}

$oldStatus = $bug['status'];

// 1. Проверка перехода по карте
if (!in_array($newStatus, status_transitions()[$oldStatus] ?? [], true)) {
    redirect('/bug_view.php?id=' . $bugId . '&err='
             . urlencode("Переход {$oldStatus} → {$newStatus} недопустим"));
}

// 2. Проверка прав роли
if (!role_can_transition($user['role'], $oldStatus, $newStatus)) {
    redirect('/bug_view.php?id=' . $bugId . '&err='
             . urlencode("Роль {$user['role']} не может переход {$oldStatus} → {$newStatus}"));
}

// 3. Транзакция
try {
    bug_change_status($pdo, $bugId, $user['id'], $oldStatus, $newStatus);
    redirect('/bug_view.php?id=' . $bugId . '&msg='
             . urlencode("Статус изменён: {$oldStatus} → {$newStatus}"));
} catch (Throwable $e) {
    error_log($e->getMessage());
    redirect('/bug_view.php?id=' . $bugId . '&err=' . urlencode('Не удалось сохранить'));
}