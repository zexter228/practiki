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
    exit('Карточка ошибки не найдена');
}

$canEdit = can_edit_bug($bug);
$canChangeStatus = ($user['role'] === 'admin');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BUG #<?= (int)$bug['id'] ?> · <?= h($bug['title']) ?></title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<p><a href="/bugs.php">← К списку ошибок</a></p>

<h1>BUG #<?= (int)$bug['id'] ?> · <?= h($bug['title']) ?></h1>

<div class="card-meta">
    <p><b>Проект:</b> <?= h($bug['project_name']) ?>
       · <b>Дата:</b> <?= h($bug['created_at']) ?></p>
    <p>
        <b>Приоритет:</b>
        <span class="badge prio-<?= h($bug['priority']) ?>"><?= h($bug['priority']) ?></span>
        · <b>Статус:</b>
        <span class="badge status-<?= h($bug['status']) ?>"><?= h($bug['status']) ?></span>
        · <b>Автор:</b> <?= h($bug['author_name']) ?>
        · <b>Исполнитель:</b> <?= h($bug['assignee_name'] ?: '—') ?>
    </p>
</div>

<?php if (!empty($_GET['saved'])): ?>
    <p class="success">Изменения сохранены.</p>
<?php endif; ?>
<?php if (!empty($_GET['msg'])): ?>
    <p class="success"><?= h($_GET['msg']) ?></p>
<?php endif; ?>

<h2>Описание</h2>
<p><?= nl2br(h($bug['description'] ?: '—')) ?></p>

<h2>Шаги воспроизведения</h2>
<pre class="steps"><?= h($bug['steps'] ?: '—') ?></pre>

<h2>Ожидаемый результат</h2>
<p><?= h($bug['expected_result'] ?: '—') ?></p>

<h2>Фактический результат</h2>
<p><?= h($bug['actual_result'] ?: '—') ?></p>

<div class="actions">
    <?php if ($canEdit): ?>
        <a class="btn-sm" href="/bug_edit.php?id=<?= (int)$bug['id'] ?>">Редактировать</a>
    <?php endif; ?>
</div>

<?php if ($canChangeStatus): ?>
    <h2>Смена статуса (только admin)</h2>
    <form method="post" action="/bug_status.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$bug['id'] ?>">
        <select name="status">
            <?php foreach (['open','in_progress','fixed','closed'] as $s): ?>
                <option value="<?= $s ?>" <?= $bug['status'] === $s ? 'selected' : '' ?>>
                    <?= $s ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Применить</button>
    </form>
<?php endif; ?>
</body>
</html>