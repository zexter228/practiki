<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/bugs_repo.php';

require_login();
$user = current_user();
$pdo  = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Некорректный ID');
}

$bug = bug_get($pdo, $id);
if (!$bug) {
    http_response_code(404);
    exit('Карточка не найдена');
}

if (!can_edit_bug($bug)) {
    http_response_code(403);
    exit('403 Forbidden: редактировать может только автор или администратор');
}

$users = users_all($pdo);
$errors = [];

$data = [
    'title'           => $bug['title'],
    'description'     => $bug['description'] ?? '',
    'steps'           => $bug['steps'] ?? '',
    'expected_result' => $bug['expected_result'] ?? '',
    'actual_result'   => $bug['actual_result'] ?? '',
    'priority'        => $bug['priority'],
    'assignee_id'     => $bug['assignee_id'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? null);

    $data['title']           = trim((string)($_POST['title'] ?? ''));
    $data['description']     = trim((string)($_POST['description'] ?? ''));
    $data['steps']           = trim((string)($_POST['steps'] ?? ''));
    $data['expected_result'] = trim((string)($_POST['expected_result'] ?? ''));
    $data['actual_result']   = trim((string)($_POST['actual_result'] ?? ''));
    $data['priority']        = (string)($_POST['priority'] ?? 'medium');
    $data['assignee_id']     = filter_input(INPUT_POST, 'assignee_id', FILTER_VALIDATE_INT) ?: null;

    if ($data['title'] === '') {
        $errors[] = 'Название обязательно';
    }
    if (!in_array($data['priority'], ['critical','high','medium','low'], true)) {
        $errors[] = 'Некорректный приоритет';
    }
    if ($data['assignee_id'] !== null) {
        $chk = $pdo->prepare('SELECT 1 FROM users WHERE id = ?');
        $chk->execute([$data['assignee_id']]);
        if (!$chk->fetchColumn()) {
            $errors[] = 'Исполнитель не найден';
        }
    }

    if (!$errors) {
        bug_update($pdo, $id, $data);
        redirect('/bug_view.php?id=' . $id . '&saved=1');
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Редактирование BUG #<?= (int)$id ?></title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<p><a href="/bug_view.php?id=<?= (int)$id ?>">← К карточке</a></p>
<h1>Редактирование BUG #<?= (int)$id ?></h1>

<?php foreach ($errors as $e): ?>
    <p class="error"><?= h($e) ?></p>
<?php endforeach; ?>

<form method="post">
    <?= csrf_field() ?>

    <label>Название *<br>
        <input name="title" value="<?= h($data['title']) ?>" required maxlength="200">
    </label><br><br>

    <label>Описание<br>
        <textarea name="description" rows="3"><?= h($data['description']) ?></textarea>
    </label><br><br>

    <label>Шаги воспроизведения<br>
        <textarea name="steps" rows="4"><?= h($data['steps']) ?></textarea>
    </label><br><br>

    <label>Ожидаемый результат<br>
        <textarea name="expected_result" rows="2"><?= h($data['expected_result']) ?></textarea>
    </label><br><br>

    <label>Фактический результат<br>
        <textarea name="actual_result" rows="2"><?= h($data['actual_result']) ?></textarea>
    </label><br><br>

    <label>Приоритет<br>
        <select name="priority">
            <?php foreach (['critical','high','medium','low'] as $p): ?>
                <option value="<?= $p ?>" <?= $data['priority'] === $p ? 'selected' : '' ?>>
                    <?= $p ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label><br><br>

    <label>Исполнитель<br>
        <select name="assignee_id">
            <option value="">— не назначен —</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>"
                    <?= (string)$data['assignee_id'] === (string)$u['id'] ? 'selected' : '' ?>>
                    <?= h($u['name']) ?> (<?= h($u['role']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </label><br><br>

    <button type="submit">Сохранить</button>
    <a href="/bug_view.php?id=<?= (int)$id ?>">Отмена</a>
</form>
</body>
</html>