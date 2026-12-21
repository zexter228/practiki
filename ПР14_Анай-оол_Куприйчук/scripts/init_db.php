<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/schema.php';
require __DIR__ . '/../src/seed.php';

$pdo = db();
createSchema($pdo);
seedDemo($pdo);

echo "✅ БД готова: data/bughunter.db\n";

$tables = $pdo->query(
    "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
)->fetchAll(PDO::FETCH_COLUMN);

echo "Таблицы: " . implode(', ', $tables) . "\n";
$bugs = (int)$pdo->query('SELECT COUNT(*) FROM bugs')->fetchColumn();
echo "Записей в bugs: {$bugs}\n";