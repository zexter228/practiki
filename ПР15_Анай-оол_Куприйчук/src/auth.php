<?php
declare(strict_types=1);

/**
 * Регистрация. Возвращает [успех: bool, ошибка: string|null].
 */
function register_user(PDO $pdo, string $name, string $email, string $password): array
{
    $name  = trim($name);
    $email = strtolower(trim($email));

    // 1. Валидация
    if ($name === '' || $email === '' || $password === '') {
        return [false, 'Заполните все поля'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [false, 'Некорректный email'];
    }
    if (mb_strlen($password) < 8) {
        return [false, 'Пароль должен быть не короче 8 символов'];
    }

    // 2. Уникальность email
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetchColumn()) {
        return [false, 'Email уже занят'];
    }

    // 3. Хешируем пароль (никогда не храним открытым!)
    $hash = password_hash($password, PASSWORD_DEFAULT);

    // 4. Вставляем
    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role)
         VALUES (:name, :email, :hash, :role)'
    );
    $stmt->execute([
        'name'  => $name,
        'email' => $email,
        'hash'  => $hash,
        'role'  => 'user',
    ]);

    return [true, null];
}

/**
 * Аутентификация. Возвращает пользователя или null.
 */
function login_user(PDO $pdo, string $email, string $password): ?array
{
    $email = strtolower(trim($email));

    $stmt = $pdo->prepare(
        'SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    // Перехешировать, если алгоритм устарел
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, $user['id']]);
    }

    return $user;
}

/** Записать пользователя в сессию */
function auth_login(array $user): void
{
    session_regenerate_id(true);      // защита от session fixation
    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['user_name'] = (string)$user['name'];
    $_SESSION['role']      = (string)($user['role'] ?? 'user');
}

/** Выход */
function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}