<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('/');
}

$errors = [];
$old = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['name']  = trim((string)($_POST['name'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $password     = (string)($_POST['password'] ?? '');

    [$ok, $err] = register_user(db(), $old['name'], $old['email'], $password);

    if ($ok) {
        redirect('/login.php?registered=1');
    }
    $errors[] = $err;
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Регистрация</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body class="auth-page">
<div class="auth-card">
    <h1>Регистрация</h1>

    <?php foreach ($errors as $e): ?>
        <p class="error"><?= h($e) ?></p>
    <?php endforeach; ?>

    <form method="post" novalidate>
        <label>Имя<br>
            <input name="name" value="<?= h($old['name']) ?>" required maxlength="100">
        </label><br><br>

        <label>Email<br>
            <input type="email" name="email" value="<?= h($old['email']) ?>" required>
        </label><br><br>

        <label>Пароль (не менее 8 символов)<br>
            <input type="password" name="password" required minlength="8">
        </label><br><br>

        <button type="submit">Зарегистрироваться</button>
    </form>

    <p>Уже есть аккаунт? <a href="/login.php">Войти</a></p>
</div>
</body>
</html>