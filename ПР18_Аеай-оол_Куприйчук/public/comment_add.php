<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/history_repo.php';

require_login();

$bugId = filter_input(INPUT_POST, 'bug_id', FILTER_VALIDATE_INT);
$text  = trim((string)($_POST['text'] ?? ''));

verify_csrf($_POST['csrf_token'] ?? null);

if (!$bugId) {
    redirect('/bugs.php?err=' . urlencode('Некорректный bug_id'));
}

$pdo  = db();
$user = current_user();

if ($text === '') {
    redirect('/bug_view.php?id=' . $bugId . '&err='
             . urlencode('Комментарий не может быть пустым'));
}

if (mb_strlen($text) > 4000) {
    redirect('/bug_view.php?id=' . $bugId . '&err='
             . urlencode('Комментарий слишком длинный'));
}

$bug = bug_get($pdo, $bugId);
if (!$bug) {
    http_response_code(404);
    exit('Ошибка не найдена');
}

comment_add($pdo, $bugId, $user['id'], $text);
redirect('/bug_view.php?id=' . $bugId . '&msg='
         . urlencode('Комментарий добавлен'));