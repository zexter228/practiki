<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';

$pdo = db();
$cols = $pdo->query("PRAGMA table_info(bugs)")->fetchAll(PDO::FETCH_ASSOC);
$have = array_column($cols, 'name');

$toAdd = [
    'expected_result' => 'TEXT',
    'actual_result'   => 'TEXT',
    'assignee_id'     => 'INTEGER',
];

foreach ($toAdd as $name => $type) {
    if (!in_array($name, $have, true)) {
        $pdo->exec("ALTER TABLE bugs ADD COLUMN {$name} {$type}");
        echo "✅ добавлено bugs.{$name}\n";
    } else {
        echo "• bugs.{$name} уже есть\n";
    }
}

echo "Готово.\n";