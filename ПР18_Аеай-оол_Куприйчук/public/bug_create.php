<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/bugs_repo.php';

require_login();
$user = current_user();
$pdo  = db();

$projects = $pdo->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
$users    = users_all($pdo);

$errors = [];
$old = [
    'project_id' => '', 'title' => '', 'description' => '',
    'steps' => '', 'expected_result' => '', 'actual_result' => '',
    'priority' => 'medium', 'assignee_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);

    $old['project_id']      = filter_input(INPUT_POST, 'project_id', FILTER_VALIDATE_INT) ?: '';
    $old['title']           = trim((string)($_POST['title'] ?? ''));
    $old['description']     = trim((string)($_POST['description'] ?? ''));
    $old['steps']           = trim((string)($_POST['steps'] ?? ''));
    $old['expected_result'] = trim((string)($_POST['expected_result'] ?? ''));
    $old['actual_result']   = trim((string)($_POST['actual_result'] ?? ''));
    $old['priority']        = (string)($_POST['priority'] ?? 'medium');
    $old['assignee_id']     = filter_input(INPUT_POST, 'assignee_id', FILTER_VALIDATE_INT) ?: null;

    // Валидация
    if ($old['title'] === '') {
        $errors[] = 'Укажите название ошибки';
    }
    if ($old['project_id'] === '') {
        $errors[] = 'Выберите проект';
    } else {
        $chk = $pdo->prepare('SELECT 1 FROM projects WHERE id = ?');
        $chk->execute([(int)$old['project_id']]);
        if (!$chk->fetchColumn()) {
            $errors[] = 'Проект не найден';
        }
    }
    if (!in_array($old['priority'], ['critical','high','medium','low'], true)) {
        $errors[] = 'Некорректный приоритет';
    }
    if ($old['assignee_id'] !== null) {
        $chk = $pdo->prepare('SELECT 1 FROM users WHERE id = ?');
        $chk->execute([$old['assignee_id']]);
        if (!$chk->fetchColumn()) {
            $errors[] = 'Исполнитель не найден';
        }
    }

    if (!$errors) {
        bug_create($pdo, [
            'project_id'      => (int)$old['project_id'],
            'author_id'       => $user['id'],        // author = сессия
            'assignee_id'     => $old['assignee_id'],
            'title'           => $old['title'],
            'description'     => $old['description'],
            'steps'           => $old['steps'],
            'expected_result' => $old['expected_result'],
            'actual_result'   => $old['actual_result'],
            'priority'        => $old['priority'],
            'status'          => 'open',
        ]);
        redirect('/bugs.php?created=1');
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Регистрация ошибки</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<p><a href="/bugs.php">← К списку ошибок</a></p>
<h1>Регистрация ошибки</h1>

<?php foreach ($errors as $e): ?>
    <p class="error"><?= h($e) ?></p>
<?php endforeach; ?>

<form method="post">
    <?= csrf_field() ?>

    <label>Проект *<br>
        <select name="project_id" required>
            <option value="">— выберите —</option>
            <?php foreach ($projects as $p): ?>
                <option value="<?= (int)$p['id'] ?>"
                    <?= (string)$old['project_id'] === (string)$p['id'] ? 'selected' : '' ?>>
                    <?= h($p['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label><br><br>

    <label>Название *<br>
        <input name="title" value="<?= h($old['title']) ?>" required maxlength="200">
    </label><br><br>

    <label>Описание<br>
        <textarea name="description" rows="3" maxlength="2000"><?= h($old['description']) ?></textarea>
    </label><br><br>

    <label>Шаги воспроизведения<br>
        <textarea name="steps" rows="4" maxlength="4000"><?= h($old['steps']) ?></textarea>
    </label><br><br>

    <label>Ожидаемый результат<br>
        <textarea name="expected_result" rows="2" maxlength="2000"><?= h($old['expected_result']) ?></textarea>
    </label><br><br>

    <label>Фактический результат<br>
        <textarea name="actual_result" rows="2" maxlength="2000"><?= h($old['actual_result']) ?></textarea>
    </label><br><br>

    <label>Приоритет<br>
        <select name="priority">
            <?php foreach (['critical','high','medium','low'] as $p): ?>
                <option value="<?= $p ?>" <?= $old['priority'] === $p ? 'selected' : '' ?>>
                    <?= $p ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label><br><br>

    <label>Исполнитель (необязательно)<br>
        <select name="assignee_id">
            <option value="">— не назначен —</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>"
                    <?= (string)$old['assignee_id'] === (string)$u['id'] ? 'selected' : '' ?>>
                    <?= h($u['name']) ?> (<?= h($u['role']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label><br><br>

    <button type="submit">Сохранить ошибку</button>
    <a href="/bugs.php">Отмена</a>
</form>
</body>
</html>