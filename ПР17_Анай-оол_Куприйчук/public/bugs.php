<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/bugs_repo.php';

require_login();
$user = current_user();
$pdo  = db();

$filters = [
    'project_id' => $_GET['project_id'] ?? '',
    'status'     => $_GET['status']     ?? '',
    'priority'   => $_GET['priority']   ?? '',
];

$bugs      = bugs_all($pdo, $filters);
$projects  = $pdo->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Ошибки</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header class="topbar">
    <div>Привет, <b><?= h($user['name']) ?></b>
        <span class="badge role-<?= h($user['role']) ?>"><?= h($user['role']) ?></span>
    </div>
    <div>
        <a href="/projects.php">Проекты</a> ·
        <a href="/bugs.php">Ошибки</a> ·
        <a href="/logout.php">Выход</a>
    </div>
</header>

<h1>Ошибки</h1>

<p><a class="btn" href="/bug_create.php">+ Зарегистрировать ошибку</a></p>

<?php if (!empty($_GET['created'])): ?>
    <p class="success">Ошибка зарегистрирована.</p>
<?php endif; ?>
<?php if (!empty($_GET['msg'])): ?>
    <p class="success"><?= h($_GET['msg']) ?></p>
<?php endif; ?>
<?php if (!empty($_GET['err'])): ?>
    <p class="error"><?= h($_GET['err']) ?></p>
<?php endif; ?>

<form method="get" class="filters">
    <select name="project_id">
        <option value="">Все проекты</option>
        <?php foreach ($projects as $p): ?>
            <option value="<?= (int)$p['id'] ?>"
                <?= (string)$filters['project_id'] === (string)$p['id'] ? 'selected' : '' ?>>
                <?= h($p['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="status">
        <option value="">Любой статус</option>
        <?php foreach (['open','in_progress','fixed','closed'] as $s): ?>
            <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>>
                <?= $s ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="priority">
        <option value="">Любой приоритет</option>
        <?php foreach (['critical','high','medium','low'] as $p): ?>
            <option value="<?= $p ?>" <?= $filters['priority'] === $p ? 'selected' : '' ?>>
                <?= $p ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Применить</button>
</form>

<table>
    <thead>
    <tr>
        <th>ID</th><th>Заголовок</th><th>Проект</th><th>Автор</th>
        <th>Исполнитель</th><th>Приоритет</th><th>Статус</th><th>Создан</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($bugs as $b): ?>
        <tr>
            <td><?= (int)$b['id'] ?></td>
            <td>
                <a href="/bug_view.php?id=<?= (int)$b['id'] ?>">
                    <?= h($b['title']) ?>
                </a>
            </td>
            <td><?= h($b['project_name']) ?></td>
            <td><?= h($b['author_name']) ?></td>
            <td><?= h($b['assignee_name'] ?: '—') ?></td>
            <td><span class="badge prio-<?= h($b['priority']) ?>"><?= h($b['priority']) ?></span></td>
            <td><span class="badge status-<?= h($b['status']) ?>"><?= h($b['status']) ?></span></td>
            <td><?= h($b['created_at']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$bugs): ?>
        <tr><td colspan="8">Ошибок нет</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</body>
</html>