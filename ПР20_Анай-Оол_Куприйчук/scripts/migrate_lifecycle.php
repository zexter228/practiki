<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';

$pdo = db();

echo "Миграция БД из ПР17 → ПР18\n";

// 1. Добавить таблицы comments и bug_history (если нет)
$pdo->exec(<<<'SQL'
    CREATE TABLE IF NOT EXISTS comments (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        bug_id      INTEGER NOT NULL,
        user_id     INTEGER NOT NULL,
        text        TEXT    NOT NULL,
        created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (bug_id)  REFERENCES bugs(id)  ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
    );
SQL);

$pdo->exec(<<<'SQL'
    CREATE TABLE IF NOT EXISTS bug_history (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        bug_id      INTEGER NOT NULL,
        user_id     INTEGER NOT NULL,
        old_status  TEXT    NOT NULL,
        new_status  TEXT    NOT NULL,
        created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (bug_id)  REFERENCES bugs(id)  ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
    );
SQL);

echo "✅ таблицы comments, bug_history проверены\n";

// 2. Конвертировать старые статусы open/in_progress/fixed/closed → New/...
$map = [
    'open'        => 'New',
    'in_progress' => 'In Progress',
    'fixed'       => 'Fixed',
    'closed'      => 'Closed',
];
foreach ($map as $old => $new) {
    $stmt = $pdo->prepare('UPDATE bugs SET status = ? WHERE status = ?');
    $stmt->execute([$new, $old]);
    if ($stmt->rowCount()) {
        echo "  → {$old} → {$new}: {$stmt->rowCount()} строк\n";
    }
}

// 3. Роли user → customer (чтобы не нарушать новый CHECK)
$pdo->exec("UPDATE users SET role = 'customer' WHERE role = 'user'");
echo "✅ роли user → customer обновлены\n";

// 4. ВАЖНО: пересоздать CHECK для status и role невозможно без DROP TABLE.
// Рекомендуем полностью пересоздать БД (см. README): rm data/bughunter.db && php scripts/init_db.php

echo "\n⚠️ Внимание: если у вас были роли 'user' или статусы open/... —\n";
echo "   SQLite не позволит изменить CHECK-констрейнт без пересоздания.\n";
echo "   Рекомендуется: rm data/bughunter.db && php scripts/init_db.php\n";