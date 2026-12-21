<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/projects_repo.php';

require_login();
$pdo = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Некорректный ID проекта');
}

$project = project_get($pdo, $id);
if (!$project) {
    http_response_code(404);
    exit('Проект не найден');
}

$bugs = $pdo->prepare(
    'SELECT id, title, status, priority FROM bugs WHERE project_id = :id ORDER BY id DESC'
);
$bugs->execute([':id' => $id]);
$bugs = $bugs->fetchAll();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · <?= h($project['name']) ?></title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<p><a href="/projects.php">← К списку проектов</a></p>

<h1><?= h($project['name']) ?></h1>
<p><b>Описание:</b> <?= h($project['description']) ?></p>
<p><b>Автор:</b> <?= h($project['author']) ?> · <b>Создан:</b> <?= h($project['created_at']) ?></p>

<h2>Ошибки проекта (<?= count($bugs) ?>)</h2>
<?php if ($bugs): ?>
    <table>
        <thead><tr><th>ID</th><th>Заголовок</th><th>Статус</th><th>Приоритет</th></tr></thead>
        <tbody>
        <?php foreach ($bugs as $b): ?>
            <tr>
                <td><?= (int)$b['id'] ?></td>
                <td><?= h($b['title']) ?></td>
                <td><span class="badge status-<?= h($b['status']) ?>"><?= h($b['status']) ?></span></td>
                <td><?= h($b['priority']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>Ошибок нет.</p>
<?php endif; ?>
</body>
</html>