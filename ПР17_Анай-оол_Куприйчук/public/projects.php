<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/projects_repo.php';

require_login();
$user = current_user();
$pdo  = db();
$projects = projects_all($pdo);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Проекты</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header class="topbar">
    <div>Привет, <b><?= h($user['name']) ?></b>
        <span class="badge role-<?= h($user['role']) ?>"><?= h($user['role']) ?></span>
    </div>
    <div>
        <a href="/projects.php">Проекты</a> ·
        <a href="/">Ошибки</a> ·
        <a href="/logout.php">Выход</a>
    </div>
</header>

<h1>Проекты</h1>

<p><a class="btn" href="/project_create.php">+ Новый проект</a></p>

<?php if (!empty($_GET['msg'])): ?>
    <p class="success"><?= h($_GET['msg']) ?></p>
<?php endif; ?>
<?php if (!empty($_GET['err'])): ?>
    <p class="error"><?= h($_GET['err']) ?></p>
<?php endif; ?>

<table>
    <thead>
    <tr>
        <th>Название</th><th>Описание</th><th>Дата</th>
        <th>Автор</th><th>Действия</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($projects as $p): ?>
        <tr>
            <td><a href="/project_view.php?id=<?= (int)$p['id'] ?>"><?= h($p['name']) ?></a></td>
            <td><?= h($p['description']) ?></td>
            <td><?= h($p['created_at']) ?></td>
            <td><?= h($p['author']) ?></td>
            <td class="actions">
                <a class="btn-sm" href="/project_view.php?id=<?= (int)$p['id'] ?>">Просмотр</a>
                <?php if (can_manage_project($p)): ?>
                    <a class="btn-sm" href="/project_edit.php?id=<?= (int)$p['id'] ?>">Изм.</a>
                    <a class="btn-sm btn-danger" href="/project_delete.php?id=<?= (int)$p['id'] ?>">Удал.</a>
                <?php else: ?>
                    <span class="muted">только чтение</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$projects): ?>
        <tr><td colspan="5">Проектов пока нет</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</body>
</html>