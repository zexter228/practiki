<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

$id     = (int)($_POST['id'] ?? 0);
$status = (string)($_POST['status'] ?? '');

$allowed = ['open', 'in_progress', 'fixed', 'closed'];

if ($id > 0 && in_array($status, $allowed, true)) {
    try {
        $stmt = db()->prepare('UPDATE bugs SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $id]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }
}

redirect('/');