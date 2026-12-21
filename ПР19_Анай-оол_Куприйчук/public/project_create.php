<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/projects_repo.php';

require_login();
$user   = current_user();
$pdo    = db();
$errors = [];
$old    = ['name' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);

    $old['name']        = trim((string)($_POST['name'] ?? ''));
    $old['description'] = trim((string)($_POST['description'] ?? ''));

    if ($old['name'] === '') {
        $errors[] = 'Введите название проекта';
    } elseif (mb_strlen($old['name']) > 200) {
        $errors[] = 'Название слишком длинное (макс. 200)';
    }

    if (!$errors) {
        // owner_id берём из сессии — его нельзя подменить в форме
        project_create($pdo, $old['name'], $old['description'], $user['id']);
        redirect('/projects.php?msg=' . urlencode('Проект создан'));
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Новый проект</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<p><a href="/projects.php">← К списку</a></p>
<h1>Новый проект</h1>

<?php foreach ($errors as $e): ?>
    <p class="error"><?= h($e) ?></p>
<?php endforeach; ?>

<form method="post">
    <?= csrf_field() ?>
    <label>Название<br>
        <input name="name" value="<?= h($old['name']) ?>" required maxlength="200">
    </label><br><br>
    <label>Описание<br>
        <textarea name="description" rows="4" maxlength="2000"><?= h($old['description']) ?></textarea>
    </label><br><br>
    <button type="submit">Создать</button>
    <a href="/projects.php">Отмена</a>
</form>
</body>
</html>