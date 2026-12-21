<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/bugs_repo.php';
require __DIR__ . '/../src/lifecycle.php';
require __DIR__ . '/../src/pagination.php';

require_login();
$user = current_user();
$pdo  = db();

$f = [
    'q'          => trim((string)($_GET['q'] ?? '')),
    'project_id' => (int)($_GET['project_id'] ?? 0),
    'status'     => (string)($_GET['status'] ?? ''),
    'priority'   => (string)($_GET['priority'] ?? ''),
    'author_id'  => (int)($_GET['author_id'] ?? 0),
    'assignee_id'=> (int)($_GET['assignee_id'] ?? 0),
    'sort'       => (string)($_GET['sort'] ?? 'date'),
    'dir'        => ((string)($_GET['dir'] ?? 'desc') === 'asc') ? 'asc' : 'desc',
    'date_from'  => (string)($_GET['date_from'] ?? ''),
    'date_to'    => (string)($_GET['date_to'] ?? ''),
];

$perPage = 10;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$total = count_bugs($pdo, $f);
$bugs  = search_bugs($pdo, $f, $perPage, $offset);

$projects = $pdo->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
$users    = users_all($pdo);

// Параметры для пагинации (без page)
$pageParams = $_GET;
unset($pageParams['page']);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Поиск ошибок</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header class="topbar">
    <div>Привет, <b><?= h($user['name']) ?></b>
        <span class="badge role-<?= h($user['role']) ?>"><?= h($user['role']) ?></span>
    </div>
    <div>
        <a href="/dashboard.php">Dashboard</a> ·
        <a href="/projects.php">Проекты</a> ·
        <a href="/bugs.php">Ошибки</a> ·
        <a href="/bugs_search.php">Поиск</a> ·
        <a href="/logout.php">Выход</a>
    </div>
</header>

<h1>Поиск и фильтрация ошибок</h1>

<form method="get" class="filters">
    <input name="q" value="<?= h($f['q']) ?>" placeholder="Поиск по названию, описанию, шагам...">

    <select name="project_id">
        <option value="0">Все проекты</option>
        <?php foreach ($projects as $p): ?>
            <option value="<?= (int)$p['id'] ?>"
                <?= $f['project_id'] === (int)$p['id'] ? 'selected' : '' ?>>
                <?= h($p['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="status">
        <option value="">Любой статус</option>
        <?php foreach (all_statuses() as $s): ?>
            <option value="<?= h($s) ?>" <?= $f['status'] === $s ? 'selected' : '' ?>>
                <?= h($s) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="priority">
        <option value="">Любой приоритет</option>
        <?php foreach (['critical','high','medium','low'] as $p): ?>
            <option value="<?= $p ?>" <?= $f['priority'] === $p ? 'selected' : '' ?>>
                <?= $p ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="author_id">
        <option value="0">Любой автор</option>
        <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>"
                <?= $f['author_id'] === (int)$u['id'] ? 'selected' : '' ?>>
                <?= h($u['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="assignee_id">
        <option value="0">Любой исполнитель</option>
        <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>"
                <?= $f['assignee_id'] === (int)$u['id'] ? 'selected' : '' ?>>
                <?= h($u['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>С даты: <input type="date" name="date_from" value="<?= h($f['date_from']) ?>"></label>
    <label>По: <input type="date" name="date_to" value="<?= h($f['date_to']) ?>"></label>

    <select name="sort">
        <?php foreach (['date'=>'Дата','priority'=>'Приоритет','status'=>'Статус','title'=>'Название'] as $k=>$v): ?>
            <option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
    </select>

    <select name="dir">
        <option value="desc" <?= $f['dir'] === 'desc' ? 'selected' : '' ?>>По убыванию</option>
        <option value="asc"  <?= $f['dir'] === 'asc'  ? 'selected' : '' ?>>По возрастанию</option>
    </select>

    <button type="submit">Применить</button>
    <a href="/bugs_search.php">Сбросить</a>
    <a href="/bugs_export.php?<?= h(http_build_query($_GET)) ?>">Экспорт CSV</a>
</form>

<p class="muted">Найдено: <b><?= $total ?></b> · Страница <?= $page ?></p>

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
            <td><a href="/bug_view.php?id=<?= (int)$b['id'] ?>"><?= h($b['title']) ?></a></td>
            <td><?= h($b['project_name']) ?></td>
            <td><?= h($b['author_name']) ?></td>
            <td><?= h($b['assignee_name'] ?: '—') ?></td>
            <td><span class="badge prio-<?= h($b['priority']) ?>"><?= h($b['priority']) ?></span></td>
            <td><span class="badge status-<?= strtolower(str_replace(' ', '_', $b['status'])) ?>">
                <?= h($b['status']) ?></span></td>
            <td><?= h($b['created_at']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$bugs): ?>
        <tr><td colspan="8">Ничего не найдено</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?= pagination_links($total, $perPage, $page, $pageParams) ?>
</body>
</html>