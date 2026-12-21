<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/schema.php';
require __DIR__ . '/../src/seed.php';
require __DIR__ . '/../src/bugs_repo.php';

$pdo = db();
createSchema($pdo);
seedDemo($pdo);

echo "=== 1. Список ошибок (READ) ===\n";
$all = bugs_all($pdo);
foreach ($all as $b) {
    printf("[%d] %-30s | %-10s | %-6s | proj=%s | author=%s\n",
        $b['id'], $b['title'], $b['status'], $b['priority'],
        $b['project_name'], $b['author_name']);
}

echo "\n=== 2. Создание ошибки (CREATE) ===\n";
$newId = bug_create($pdo, [
    'project_id'      => 1,
    'author_id'       => 3,
    'assignee_id'     => 2,
    'title'           => 'Test bug',
    'description'     => 'desc',
    'steps'           => '1..2..3',
    'expected_result' => 'ok',
    'actual_result'   => 'fail',
    'priority'        => 'high',
    'status'          => 'open',
]);
$bug = bug_get($pdo, $newId);
if (!$bug || $bug['title'] !== 'Test bug') {
    echo "❌ не создан\n"; exit(1);
}
echo "✅ создан id={$newId}, author={$bug['author_name']}\n";

echo "\n=== 3. Редактирование (UPDATE) ===\n";
bug_update($pdo, $newId, [
    'title'           => 'Test bug renamed',
    'description'     => 'new desc',
    'steps'           => '1..2',
    'expected_result' => 'ok',
    'actual_result'   => 'fail',
    'priority'        => 'critical',
    'assignee_id'     => 1,
]);
$bug = bug_get($pdo, $newId);
if ($bug['title'] !== 'Test bug renamed' || $bug['priority'] !== 'critical') {
    echo "❌ не обновилось\n"; exit(1);
}
echo "✅ обновлено: {$bug['title']} / {$bug['priority']}\n";

echo "\n=== 4. Смена статуса ===\n";
bug_set_status($pdo, $newId, 'in_progress');
if (bug_get($pdo, $newId)['status'] !== 'in_progress') {
    echo "❌ статус не сменился\n"; exit(1);
}
echo "✅ статус = in_progress\n";

echo "\n=== 5. Фильтры ===\n";
$byStatus = bugs_all($pdo, ['status' => 'open']);
echo "open-ошибок: " . count($byStatus) . "\n";
if (count($byStatus) < 1) { echo "❌ пусто\n"; exit(1); }
$byPrio = bugs_all($pdo, ['priority' => 'critical']);
echo "critical-ошибок: " . count($byPrio) . "\n";

echo "\n=== 6. Права: can_edit_bug ===\n";
$_SESSION['user_id']   = 3; // QA
$_SESSION['role']      = 'user';
$_SESSION['user_name'] = 'Петрова Мария';
$qaBug = bug_get($pdo, 1);    // QA автор
if (!can_edit_bug($qaBug)) { echo "❌ QA не может свой\n"; exit(1); }
echo "✅ QA может редактировать свою\n";

$devBug = bug_get($pdo, 2);   // автор dev
if (can_edit_bug($devBug)) { echo "❌ QA может чужую\n"; exit(1); }
echo "✅ QA не может редактировать чужую\n";

$_SESSION['user_id'] = 1; $_SESSION['role'] = 'admin';
if (!can_edit_bug($devBug)) { echo "❌ admin не может\n"; exit(1); }
echo "✅ admin может редактировать любую\n";

echo "\n=== 7. SQL-инъекция в title ===\n";
$evil = "x'); DROP TABLE users; --";
$id = bug_create($pdo, [
    'project_id' => 1, 'author_id' => 1, 'assignee_id' => null,
    'title' => $evil, 'description' => '', 'steps' => '',
    'expected_result' => '', 'actual_result' => '',
    'priority' => 'low', 'status' => 'open',
]);
$saved = bug_get($pdo, $id);
if ($saved['title'] !== $evil) { echo "❌ имя исказилось\n"; exit(1); }
echo "✅ опасное имя сохранено как строка, users count = "
   . (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() . "\n";

echo "\n✅ Все проверки ПР17 пройдены\n";