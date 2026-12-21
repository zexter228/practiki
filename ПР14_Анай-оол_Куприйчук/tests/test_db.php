<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/schema.php';
require __DIR__ . '/../src/seed.php';

$pdo = db();
createSchema($pdo);
seedDemo($pdo);

echo "=== 1. SELECT: список дефектов ===\n";
$rows = $pdo->query(
    'SELECT b.id, b.title, b.status, u.name AS author
     FROM bugs b JOIN users u ON u.id = b.user_id
     ORDER BY b.id'
)->fetchAll();

foreach ($rows as $r) {
    printf("[%d] %-22s | %-11s | %s\n",
        $r['id'], $r['title'], $r['status'], $r['author']);
}

echo "\n=== 2. Проверка CHECK (запрещённый статус) ===\n";
try {
    $pdo->exec("INSERT INTO bugs (title, status, priority, user_id, project_id)
                VALUES ('bad', 'unknown', 'low', 1, 1)");
    echo "❌ CHECK не сработал\n";
    exit(1);
} catch (PDOException $e) {
    echo "✅ CHECK сработал: " . $e->getMessage() . "\n";
}

echo "\n=== 3. Проверка FOREIGN KEY (несуществующий user) ===\n";
try {
    $pdo->exec("INSERT INTO bugs (title, status, priority, user_id, project_id)
                VALUES ('bad2', 'open', 'low', 999, 1)");
    echo "❌ FK не сработал\n";
    exit(1);
} catch (PDOException $e) {
    echo "✅ FK сработал: " . $e->getMessage() . "\n";
}

echo "\n=== 4. Проверка UNIQUE (повтор email) ===\n";
try {
    $pdo->exec("INSERT INTO users (name, email, password_hash)
                VALUES ('Dup', 'ivanov@bh.local', 'x')");
    echo "❌ UNIQUE не сработал\n";
    exit(1);
} catch (PDOException $e) {
    echo "✅ UNIQUE сработал: " . $e->getMessage() . "\n";
}

echo "\n✅ Все проверки пройдены\n";