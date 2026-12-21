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
    exit('Некорректный ID');
}

$project = project_get($pdo, $id);
if (!$project) {
    http_response_code(404);
    exit('Проект не найден');
}

// Права: владелец или admin
if (!can_manage_project($project)) {
    http_response_code(403);
    exit('403 Forbidden: вы не владелец проекта');
}

$errors = [];
$name = $project['name'];
$desc = $project['description'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);

    $name = trim((string)($_POST['name'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));

    if ($name === '') {
        $errors[] = 'Введите название проекта';
    } elseif (mb_strlen($name) > 200) {
        $errors[] = 'Название слишком длинное (макс. 200)';
    }

    if (!$errors) {
        project_update($pdo, $id, $name, $desc);
        redirect('/projects.php?msg=' . urlencode('Проект обновлён'));
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Редактирование</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<p><a href="/projects.php">← К списку</a></p>
<h1>Редактирование проекта #<?= (int)$id ?></h1>

<?php foreach ($errors as $e): ?>
    <p class="error"><?= h($e) ?></p>
<?php endforeach; ?>

<form method="post">
    <?= csrf_field() ?>
    <label>Название<br>
        <input name="name" value="<?= h($name) ?>" required maxlength="200">
    </label><br><br>
    <label>Описание<br>
        <textarea name="description" rows="4" maxlength="2000"><?= h($desc) ?></textarea>
    </label><br><br>
    <button type="submit">Сохранить</button>
    <a href="/projects.php">Отмена</a>
</form>
</body>
</html>