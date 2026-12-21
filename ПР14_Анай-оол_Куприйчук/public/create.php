<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';

$pdo = db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO bugs (title, description, status, priority, user_id, project_id)
             VALUES (:title, :description, :status, :priority, :user_id, :project_id)'
        );
        $stmt->execute([
            'title'       => trim((string)($_POST['title'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'status'      => $_POST['status']   ?? 'open',
            'priority'    => $_POST['priority'] ?? 'medium',
            'user_id'     => (int)($_POST['user_id'] ?? 0),
            'project_id'  => (int)($_POST['project_id'] ?? 0),
        ]);
        redirect('/');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'Не удалось сохранить дефект. Проверьте данные.';
    }
}

$users    = $pdo->query('SELECT id, name FROM users ORDER BY name')->fetchAll();
$projects = $pdo->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Новый дефект</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<h1>Новый дефект</h1>

<?php if ($error): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>

<form method="post">
    <label>Заголовок<br><input name="title" required maxlength="200"></label><br><br>
    <label>Описание<br><textarea name="description" rows="4"></textarea></label><br><br>

    <label>Статус<br>
        <select name="status">
            <option value="open">open</option>
            <option value="in_progress">in_progress</option>
            <option value="fixed">fixed</option>
            <option value="closed">closed</option>
        </select>
    </label><br><br>

    <label>Приоритет<br>
        <select name="priority">
            <option value="low">low</option>
            <option value="medium" selected>medium</option>
            <option value="high">high</option>
            <option value="critical">critical</option>
        </select>
    </label><br><br>

    <label>Автор<br>
        <select name="user_id" required>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>"><?= h($u['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label><br><br>

    <label>Проект<br>
        <select name="project_id" required>
            <?php foreach ($projects as $p): ?>
                <option value="<?= (int)$p['id'] ?>"><?= h($p['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label><br><br>

    <button type="submit">Создать</button>
    <a href="/">Отмена</a>
</form>
</body>
</html>