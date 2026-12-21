<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/schema.php';
require __DIR__ . '/../src/seed.php';
require __DIR__ . '/../src/auth.php';

$pdo = db();
createSchema($pdo);
seedDemo($pdo);

echo "=== 1. Регистрация нового пользователя ===\n";
$email = 'newuser_' . time() . '@test.local';
[$ok, $err] = register_user($pdo, 'Тестовый Юзер', $email, 'password123');
if (!$ok) {
    echo "❌ $err\n";
    exit(1);
}
echo "✅ зарегистрирован: $email\n";

echo "\n=== 2. Пароль не хранится открытым ===\n";
$stmt = $pdo->prepare('SELECT password_hash FROM users WHERE email = ?');
$stmt->execute([$email]);
$hash = (string)$stmt->fetchColumn();
if ($hash === '' || $hash === 'password123') {
    echo "❌ пароль хранится открыто\n";
    exit(1);
}
echo "✅ хеш: " . substr($hash, 0, 20) . "…\n";

echo "\n=== 3. Повторная регистрация того же email ===\n";
[$ok2, $err2] = register_user($pdo, 'Дубль', $email, 'password123');
if ($ok2) { echo "❌ дубль прошёл\n"; exit(1); }
echo "✅ отклонён: $err2\n";

echo "\n=== 4. Валидация слабого пароля ===\n";
[$ok3, $err3] = register_user($pdo, 'X', 'x_' . time() . '@t.local', '123');
if ($ok3) { echo "❌ слабый пароль принят\n"; exit(1); }
echo "✅ отклонён: $err3\n";

echo "\n=== 5. Вход с правильными данными ===\n";
$user = login_user($pdo, $email, 'password123');
if (!$user) { echo "❌ вход не удался\n"; exit(1); }
echo "✅ вошёл: {$user['name']} (role={$user['role']})\n";

echo "\n=== 6. Вход с неверным паролем ===\n";
if (login_user($pdo, $email, 'wrong')) { echo "❌ пустило\n"; exit(1); }
echo "✅ отказ\n";

echo "\n=== 7. password_verify на admin ===\n";
$admin = login_user($pdo, 'admin@bh.local', 'admin123');
if (!$admin || $admin['role'] !== 'admin') { echo "❌ admin не вошёл\n"; exit(1); }
echo "✅ admin вошёл с ролью {$admin['role']}\n";

echo "\n✅ Все проверки ПР15 пройдены\n";