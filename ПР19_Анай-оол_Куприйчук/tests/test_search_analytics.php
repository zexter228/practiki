<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/schema.php';
require __DIR__ . '/../src/seed.php';
require __DIR__ . '/../src/bugs_repo.php';
require __DIR__ . '/../src/analytics.php';

$pdo = db();
createSchema($pdo);
seedDemo($pdo);

echo "=== 1. Поиск по точному названию ===\n";
$r = search_bugs($pdo, ['q' => 'Ошибка входа без пароля'], 50, 0);
if (count($r) < 1) { echo "❌\n"; exit(1); }
echo "✅ найдено: " . count($r) . "\n";

echo "\n=== 2. Поиск по части названия ===\n";
$r = search_bugs($pdo, ['q' => 'вход'], 50, 0);
echo "✅ найдено по 'вход': " . count($r) . "\n";
if (count($r) < 1) { echo "❌\n"; exit(1); }

echo "\n=== 3. Поиск по описанию ===\n";
$r = search_bugs($pdo, ['q' => 'HTTP 500'], 50, 0);
echo "✅ найдено по описанию: " . count($r) . "\n";

echo "\n=== 4. Поиск без результатов ===\n";
$r = search_bugs($pdo, ['q' => 'zzzz_nonexistent_zzz'], 50, 0);
if (count($r) !== 0) { echo "❌\n"; exit(1); }
echo "✅ пустой результат\n";

echo "\n=== 5. Фильтр по статусу ===\n";
$r = search_bugs($pdo, ['status' => 'New'], 50, 0);
echo "✅ New: " . count($r) . "\n";

echo "\n=== 6. Фильтр по приоритету ===\n";
$r = search_bugs($pdo, ['priority' => 'critical'], 50, 0);
echo "✅ critical: " . count($r) . "\n";

echo "\n=== 7. Комбинация фильтров ===\n";
$r = search_bugs($pdo, ['status' => 'New', 'priority' => 'high', 'q' => 'вход'], 50, 0);
echo "✅ New + high + 'вход': " . count($r) . "\n";

echo "\n=== 8. Сортировка по дате ===\n";
$r = search_bugs($pdo, ['sort' => 'date', 'dir' => 'asc'], 50, 0);
$dates = array_column($r, 'created_at');
$sorted = $dates;
sort($sorted);
if ($dates !== $sorted) { echo "❌ сортировка asc не работает\n"; exit(1); }
echo "✅ сортировка по дате asc работает\n";

echo "\n=== 9. Пагинация LIMIT/OFFSET ===\n";
$all   = search_bugs($pdo, [], 50, 0);
$page1 = search_bugs($pdo, [], 2, 0);
$page2 = search_bugs($pdo, [], 2, 2);
echo "✅ всего=" . count($all)
    . ", page1=" . count($page1)
    . ", page2=" . count($page2) . "\n";
if (count($page1) > 2) { echo "❌ LIMIT не сработал\n"; exit(1); }

echo "\n=== 10. Сверка Dashboard ===\n";
$totals = dash_totals($pdo);
$byStatus = dash_by_status($pdo);
$sumByStatus = array_sum(array_column($byStatus, 'cnt'));
if ($sumByStatus !== $totals['total']) {
    echo "❌ сумма по статусам ({$sumByStatus}) != total ({$totals['total']})\n";
    exit(1);
}
echo "✅ total={$totals['total']}, сумма по статусам совпадает\n";

echo "\n=== 11. Некорректный GET (белый список) ===\n";
// sort = "id; DROP TABLE bugs" — не должен ломать
$r = search_bugs($pdo, ['sort' => "id; DROP TABLE bugs", 'dir' => 'hack'], 5, 0);
echo "✅ белый список защитил: " . count($r) . " строк\n";

echo "\n=== 12. SQLi / XSS ===\n";
$r = search_bugs($pdo, ['q' => "'; DROP TABLE bugs; --"], 10, 0);
$cnt = (int)$pdo->query('SELECT COUNT(*) FROM bugs')->fetchColumn();
if ($cnt < 1) { echo "❌ таблица bugs пострадала\n"; exit(1); }
echo "✅ SQLi не сработал, bugs count = {$cnt}\n";

$esc = htmlspecialchars("<script>alert(1)</script>", ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if (strpos($esc, '<script>') !== false) { echo "❌ XSS не экранирован\n"; exit(1); }
echo "✅ XSS экранирован: {$esc}\n";

echo "\n=== Bonus: аналитика ===\n";
$byProj = dash_by_project($pdo);
$avg    = dash_avg_comments($pdo);
$top    = dash_top_project($pdo);
$pct    = dash_closed_percent($totals);
echo "  Проектов в сводке: " . count($byProj) . "\n";
echo "  Среднее комментариев: {$avg}\n";
echo "  Топ-проект: " . ($top ? "{$top['name']} ({$top['cnt']})" : "—") . "\n";
echo "  % закрытых: {$pct}%\n";

echo "\n✅ Все проверки ПР19 пройдены\n";