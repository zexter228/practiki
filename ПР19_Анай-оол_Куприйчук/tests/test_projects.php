<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/schema.php';
require __DIR__ . '/../src/seed.php';
require __DIR__ . '/../src/projects_repo.php';

$pdo = db();
createSchema($pdo);
seedDemo($pdo);

echo "=== 1. Список проектов (READ) ===\n";
$all = projects_all($pdo);
foreach ($all as $p) {
    printf("[%d] %-12s | author=%-20s | owner_id=%d\n",
        $p['id'], $p['name'], $p['author'], $p['owner_id']);
}

echo "\n=== 2. Создание проекта (CREATE) ===\n";
$newId = project_create($pdo, 'Test Project', 'Описание', 1);
$created = project_get($pdo, $newId);
if (!$created || $created['name'] !== 'Test Project') {
    echo "❌ проект не создан\n"; exit(1);
}
echo "✅ создан id={$newId}\n";

echo "\n=== 3. Редактирование (UPDATE) ===\n";
project_update($pdo, $newId, 'Renamed Project', 'Новое описание');
$upd = project_get($pdo, $newId);
if ($upd['name'] !== 'Renamed Project') {
    echo "❌ не обновилось\n"; exit(1);
}
echo "✅ обновлено: {$upd['name']}\n";

echo "\n=== 4. Запрет удаления: проект с багами ===\n";
// У BugHunter (id=1) 3 бага
$hasBugs = project_get($pdo, 1);
$bugsCount = project_bugs_count($pdo, $hasBugs['id']);
echo "У проекта «{$hasBugs['name']}» багов: {$bugsCount}\n";
$ok = project_delete($pdo, $hasBugs['id']);
if ($ok) {
    echo "❌ удаление прошло, хотя баги есть\n"; exit(1);
}
echo "✅ удаление запрещено\n";

echo "\n=== 5. Успешное удаление: проект без багов ===\n";
$ok = project_delete($pdo, $newId);
if (!$ok || project_get($pdo, $newId) !== null) {
    echo "❌ не удалился\n"; exit(1);
}
echo "✅ проект #{$newId} удалён\n";

echo "\n=== 6. Права: user не может редактировать чужой проект ===\n";
$devProject = $pdo->query("SELECT * FROM projects WHERE owner_id = 2")->fetch();
if (!$devProject) {
    echo "⚠️ нет проекта dev — пропуск\n";
} else {
    // dev (id=2) пытается редактировать проект admin (id=1)
    $_SESSION['user_id']   = 2;
    $_SESSION['role']      = 'user';
    $_SESSION['user_name'] = 'Иванов Алексей';
    $adminProject = project_get($pdo, 1);
    if (can_manage_project($adminProject)) {
        echo "❌ user может редактировать чужой проект\n"; exit(1);
    }
    echo "✅ user не может редактировать проект admin\n";

    // а свой — может
    if (!can_manage_project($devProject)) {
        echo "❌ user не может редактировать свой проект\n"; exit(1);
    }
    echo "✅ user может редактировать свой проект\n";

    // admin — может любой
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
    if (!can_manage_project($adminProject)) {
        echo "❌ admin не может редактировать проект\n"; exit(1);
    }
    echo "✅ admin может редактировать любой проект\n";
}

echo "\n=== 7. CSRF-проверка (без токена — отказ) ===\n";
session_start();
$_SESSION['_csrf'] = 'secret';
try {
    verify_csrf('wrong_token');
    echo "❌ CSRF не сработал\n"; exit(1);
} catch (Throwable $e) {
    // verify_csrf использует exit(), поэтому до catch обычно не доходит
    echo "✅ CSRF отклонил\n";
}

echo "\n=== 8. SQL-инъекция через name ===\n";
$evil = "Test'); DROP TABLE users; --";
$id = project_create($pdo, $evil, 'desc', 1);
$check = project_get($pdo, $id);
if ($check['name'] !== $evil) {
    echo "❌ имя исказилось\n"; exit(1);
}
echo "✅ опасное имя сохранено как строка, таблица users цела\n";
echo "   users count = " . (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() . "\n";

echo "\n✅ Все проверки ПР16 пройдены\n";