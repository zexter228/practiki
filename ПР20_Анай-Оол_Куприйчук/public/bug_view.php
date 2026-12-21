<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/bugs_repo.php';
require __DIR__ . '/../src/lifecycle.php';
require __DIR__ . '/../src/history_repo.php';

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

$history  = bug_history_all($pdo, $id);
$comments = comments_all($pdo, $id);

$canEdit = can_edit_bug($bug);
$available = available_transitions($user['role'], $bug['status']);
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
        <span class="badge status-<?= strtolower(str_replace(' ', '_', $bug['status'])) ?>">
            <?= h($bug['status']) ?>
        </span>
        · <b>Автор:</b> <?= h($bug['author_name']) ?>
        · <b>Исполнитель:</b> <?= h($bug['assignee_name'] ?: '—') ?>
    </p>
</div>

<?php if (!empty($_GET['msg'])): ?>
    <p class="success"><?= h($_GET['msg']) ?></p>
<?php endif; ?>
<?php if (!empty($_GET['err'])): ?>
    <p class="error"><?= h($_GET['err']) ?></p>
<?php endif; ?>

<h2>Описание</h2>
<p><?= nl2br(h($bug['description'] ?: '—')) ?></p>

<h2>Шаги воспроизведения</h2>
<pre class="steps"><?= h($bug['steps'] ?: '—') ?></pre>

<h2>Ожидаемый результат</h2>
<p><?= h($bug['expected_result'] ?: '—') ?></p>

<h2>Фактический результат</h2>
<p><?= h($bug['actual_result'] ?: '—') ?></p>

<?php if ($canEdit): ?>
    <p><a class="btn-sm" href="/bug_edit.php?id=<?= (int)$bug['id'] ?>">
        Редактировать карточку
    </a></p>
<?php endif; ?>

<hr>
<h2>Смена статуса</h2>

<?php if (!$available): ?>
    <p class="muted">
        Для роли <b><?= h($user['role']) ?></b> и статуса
        <b><?= h($bug['status']) ?></b> доступных переходов нет.
    </p>
<?php else: ?>
    <form method="post" action="/bug_status.php">
        <?= csrf_field() ?>
        <input type="hidden" name="bug_id" value="<?= (int)$bug['id'] ?>">
        <label>Новый статус:
            <select name="new_status" required>
                <?php foreach ($available as $s): ?>
                    <option value="<?= h($s) ?>"><?= h($s) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Применить</button>
    </form>
<?php endif; ?>

<hr>
<h2>История изменений (<?= count($history) ?>)</h2>
<?php if ($history): ?>
    <table>
        <thead>
        <tr><th>Дата</th><th>Автор</th><th>Было</th><th>Стало</th></tr>
        </thead>
        <tbody>
        <?php foreach ($history as $hrow): ?>
            <tr>
                <td><?= h($hrow['created_at']) ?></td>
                <td><?= h($hrow['user_name']) ?>
                    <span class="badge role-<?= h($hrow['user_role']) ?>">
                        <?= h($hrow['user_role']) ?>
                    </span>
                </td>
                <td><span class="badge status-<?= strtolower(str_replace(' ', '_', $hrow['old_status'])) ?>">
                    <?= h($hrow['old_status']) ?></span></td>
                <td><span class="badge status-<?= strtolower(str_replace(' ', '_', $hrow['new_status'])) ?>">
                    <?= h($hrow['new_status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p class="muted">Переходов ещё не было.</p>
<?php endif; ?>

<hr>
<h2>Комментарии (<?= count($comments) ?>)</h2>

<?php if ($comments): ?>
    <div class="comments">
        <?php foreach ($comments as $c): ?>
            <div class="comment">
                <div class="comment-head">
                    <b><?= h($c['author_name']) ?></b>
                    <span class="badge role-<?= h($c['author_role']) ?>">
                        <?= h($c['author_role']) ?>
                    </span>
                    <span class="muted">· <?= h($c['created_at']) ?></span>
                </div>
                <div class="comment-body"><?= nl2br(h($c['text'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="muted">Комментариев пока нет.</p>
<?php endif; ?>

<form method="post" action="/comment_add.php" class="comment-form">
    <?= csrf_field() ?>
    <input type="hidden" name="bug_id" value="<?= (int)$bug['id'] ?>">
    <label>Ваш комментарий<br>
        <textarea name="text" rows="3" required maxlength="4000"></textarea>
    </label><br><br>
    <button type="submit">Отправить</button>
</form>
</body>
</html>