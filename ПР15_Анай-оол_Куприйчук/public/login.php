<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('/');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $user = login_user(db(), $email, $password);

    if ($user) {
        auth_login($user);
        redirect('/');
    }
    // Не раскрываем, что именно неверно — email или пароль
    $error = 'Неверный email или пароль';
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Вход</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body class="auth-page">
<div class="auth-card">
    <h1>Вход</h1>

    <?php if (!empty($_GET['registered'])): ?>
        <p class="success">Регистрация успешна. Войдите.</p>
    <?php endif; ?>

    <?php if (!empty($_GET['logout'])): ?>
        <p class="success">Вы вышли из системы.</p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= h($error) ?></p>
    <?php endif; ?>

    <form method="post" novalidate>
        <label>Email<br>
            <input type="email" name="email" value="<?= h($email) ?>" required>
        </label><br><br>

        <label>Пароль<br>
            <input type="password" name="password" required>
        </label><br><br>

        <button type="submit">Войти</button>
    </form>

    <p>Нет аккаунта? <a href="/register.php">Регистрация</a></p>
</div>
</body>
</html>