<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

require_login();
$user = current_user();
$pdo  = db();

$status = $_GET['status'] ?? '';
$sql = 'SELECT b.id, b.title, b.status, b.priority, b.created_at,
               u.name AS author, p.name AS project
        FROM bugs b
        JOIN users    u ON u.id = b.user_id
        JOIN projects p ON p.id = b.project_id';
$params = [];

if ($status !== '' && in_array($status, ['open','in_progress','fixed','closed'], true)) {
    $sql .= ' WHERE b.status = :status';
    $params['status'] = $status;
}
$sql .= ' ORDER BY b.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bugs = $stmt->fetchAll();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Дефекты</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header class="topbar">
    <div>Привет, <b><?= h($user['name']) ?></b>
        <span class="badge role-<?= h($user['role']) ?>"><?= h($user['role']) ?></span>
    </div>
    <div>
        <a href="/">Все</a> ·
        <a href="/?status=open">open</a> ·
        <a href="/?status=in_progress">in_progress</a> ·
        <a href="/?status=fixed">fixed</a> ·
        <a href="/?status=closed">closed</a>
        | <a href="/logout.php">Выход</a>
    </div>
</header>

<h1>BugHunter · Дефекты</h1>

<p><a href="/create.php">+ Новый дефект</a></p>

<table>
    <thead>
    <tr>
        <th>ID</th><th>Заголовок</th><th>Статус</th><th>Приоритет</th>
        <th>Автор</th><th>Проект</th><th>Создан</th><th></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($bugs as $b): ?>
        <tr>
            <td><?= (int)$b['id'] ?></td>
            <td><?= h($b['title']) ?></td>
            <td><span class="badge status-<?= h($b['status']) ?>"><?= h($b['status']) ?></span></td>
            <td><?= h($b['priority']) ?></td>
            <td><?= h($b['author']) ?></td>
            <td><?= h($b['project']) ?></td>
            <td><?= h($b['created_at']) ?></td>
            <td>
                <?php if ($user['role'] === 'admin'): ?>
                    <form method="post" action="/status.php" style="display:inline">
                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                        <select name="status">
                            <?php foreach (['open','in_progress','fixed','closed'] as $s): ?>
                                <option value="<?= $s ?>" <?= $b['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">OK</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>