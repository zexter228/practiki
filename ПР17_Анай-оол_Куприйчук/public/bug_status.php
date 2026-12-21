<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/bugs_repo.php';

require_admin();

$id     = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = (string)($_POST['status'] ?? '');
$allowed = ['open','in_progress','fixed','closed'];

verify_csrf($_POST['csrf_token'] ?? null);

if ($id && in_array($status, $allowed, true)) {
    bug_set_status(db(), $id, $status);
    redirect('/bug_view.php?id=' . $id . '&msg=' . urlencode('Статус обновлён'));
}

redirect('/bugs.php');