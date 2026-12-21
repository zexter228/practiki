<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/projects_repo.php';

require_login();
$pdo  = db();
$user = current_user();

// Показ подтверждения (GET)
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Некорректный ID');
}
$project = project_get($pdo, $id);
if (!$project) {
    http_response_code(404);
    exit('Проект не найден');
}
if (!can_manage_project($project)) {
    http_response_code(403);
    exit('403 Forbidden: нельзя удалить чужой проект');
}

// Удаление (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);

    $postId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($postId !== $id) {
        http_response_code(400);
        exit('ID не совпадает');
    }

    $bugs = project_bugs_count($pdo, $id);
    if ($bugs > 0) {
        redirect('/projects.php?err=' . urlencode(
            "Удаление запрещено: к проекту привязано ошибок: {$bugs}"
        ));
    }

    $ok = project_delete($pdo, $id);
    if ($ok) {
        redirect('/projects.php?msg=' . urlencode('Проект удалён'));
    }
    redirect('/projects.php?err=' . urlencode('Не удалось удалить проект'));
}

$bugs = project_bugs_count($pdo, $id);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Удаление</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<p><a href="/projects.php">← К списку</a></p>
<h1>Удалить проект?</h1>

<p><b><?= h($project['name']) ?></b></p>
<p><?= h($project['description']) ?></p>

<?php if ($bugs > 0): ?>
    <p class="error">
        Удаление запрещено: к проекту привязано ошибок: <b><?= $bugs ?></b>.
        Сначала удалите или перенесите их.
    </p>
    <p><a href="/projects.php">Назад</a></p>
<?php else: ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <button type="submit" class="btn-danger">Удалить</button>
        <a href="/projects.php">Отмена</a>
    </form>
<?php endif; ?>
</body>
</html>