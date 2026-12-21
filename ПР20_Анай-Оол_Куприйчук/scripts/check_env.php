<?php
declare(strict_types=1);

echo "=== Проверка окружения BugHunter ===\n";
echo "PHP: " . PHP_VERSION . " " . (PHP_VERSION_ID >= 80000 ? "✅" : "❌ нужен 8+") . "\n";

$ext = ['pdo', 'pdo_sqlite', 'session', 'mbstring'];
foreach ($ext as $e) {
    echo str_pad("ext-$e", 15) . ": " . (extension_loaded($e) ? "✅" : "❌") . "\n";
}

$dataDir = __DIR__ . '/../data';
echo "data/ writable: " . (is_writable($dataDir) || is_writable(dirname($dataDir)) ? "✅" : "❌") . "\n";

$dbFile = $dataDir . '/bughunter.db';
echo "DB exists: " . (file_exists($dbFile) ? "✅ ({$dbFile})" : "⚠️  нет — запустите scripts/init_db.php") . "\n";

// Проверка sqlite3 версии
$v = (new PDO('sqlite::memory:'))->query('select sqlite_version()')->fetchColumn();
echo "SQLite: {$v}\n";
echo "=== Готово ===\n";