<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';

$pdo = db();

// Проверяем, есть ли колонка owner_id
$cols = $pdo->query("PRAGMA table_info(projects)")->fetchAll(PDO::FETCH_ASSOC);
$hasOwner = false;
foreach ($cols as $c) {
    if ($c['name'] === 'owner_id') {
        $hasOwner = true;
        break;
    }
}

if ($hasOwner) {
    echo "✅ Колонка projects.owner_id уже есть — миграция не требуется\n";
    exit(0);
}

// Добавляем колонку (SQLite не позволяет сразу с FK на существующей таблице — добавляем без REFERENCES)
$pdo->exec('ALTER TABLE projects ADD COLUMN owner_id INTEGER');

// Проставляем владельца: первого admin, иначе первого пользователя
$ownerId = (int)$pdo->query(
    "SELECT id FROM users ORDER BY (role = 'admin') DESC, id ASC LIMIT 1"
)->fetchColumn();

if ($ownerId > 0) {
    $pdo->prepare('UPDATE projects SET owner_id = ? WHERE owner_id IS NULL')
        ->execute([$ownerId]);
}

echo "✅ Миграция выполнена: projects.owner_id добавлена, владелец = {$ownerId}\n";