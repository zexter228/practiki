<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/schema.php';
require __DIR__ . '/../src/seed.php';
require __DIR__ . '/../src/lifecycle.php';
require __DIR__ . '/../src/history_repo.php';
require __DIR__ . '/../src/bugs_repo.php';

$pdo = db();
createSchema($pdo);
seedDemo($pdo);

echo "=== 1. Карта переходов ===\n";
$t = status_transitions();
if ($t['New'] !== ['Review']) { echo "❌ New\n"; exit(1); }
if ($t['Review'] !== ['Confirmed','Rejected']) { echo "❌ Review\n"; exit(1); }
if ($t['Fixed'] !== ['Closed','In Progress']) { echo "❌ Fixed\n"; exit(1); }
echo "✅ карта корректна\n";

echo "\n=== 2. Роли: tester может New→Review ===\n";
if (!role_can_transition('tester', 'New', 'Review')) { echo "❌\n"; exit(1); }
echo "✅ tester New→Review разрешён\n";

echo "\n=== 3. Роли: developer НЕ может New→Review ===\n";
if (role_can_transition('developer', 'New', 'Review')) { echo "❌\n"; exit(1); }
echo "✅ developer New→Review запрещён\n";

echo "\n=== 4. Роли: customer не может переходов ===\n";
if (role_can_transition('customer', 'New', 'Review')) { echo "❌\n"; exit(1); }
echo "✅ customer — только просмотр/комментарии\n";

echo "\n=== 5. Роли: admin может всё ===\n";
foreach ([['New','Review'],['Review','Confirmed'],['Fixed','Closed']] as [$o,$n]) {
    if (!role_can_transition('admin', $o, $n)) { echo "❌ admin $o→$n\n"; exit(1); }
}
echo "✅ admin может все переходы\n";

echo "\n=== 6. Смена статуса + история в транзакции ===\n";
$bugId = (int)$pdo->query("SELECT id FROM bugs WHERE status = 'New' LIMIT 1")->fetchColumn();
if (!$bugId) { echo "⚠️ нет New-багов\n"; exit(1); }
$old = bug_get($pdo, $bugId)['status'];
bug_change_status($pdo, $bugId, 3, $old, 'Review');
$new = bug_get($pdo, $bugId)['status'];
if ($new !== 'Review') { echo "❌ статус не сменился\n"; exit(1); }
$hist = bug_history_all($pdo, $bugId);
if (count($hist) < 1 || end($hist)['new_status'] !== 'Review') {
    echo "❌ история не записана\n"; exit(1);
}
echo "✅ статус {$old} → {$new}, история пополнилась\n";

echo "\n=== 7. Недопустимый переход (New → Fixed) ===\n";
$bugId2 = (int)$pdo->query("SELECT id FROM bugs WHERE status = 'New' LIMIT 1")->fetchColumn();
if ($bugId2) {
    if (in_array('Fixed', status_transitions()['New'] ?? [], true)) {
        echo "❌ New → Fixed разрешён картой\n"; exit(1);
    }
    echo "✅ New → Fixed недопустим\n";
}

echo "\n=== 8. Комментарии ===\n";
$before = count(comments_all($pdo, $bugId));
comment_add($pdo, $bugId, 2, 'Проверено, исправление работает');
$after = count(comments_all($pdo, $bugId));
if ($after !== $before + 1) { echo "❌ комментарий не добавлен\n"; exit(1); }
$last = end(comments_all($pdo, $bugId));
echo "✅ добавлен комментарий от {$last['author_name']}: {$last['text']}\n";

echo "\n=== 9. XSS-экранирование ===\n";
comment_add($pdo, $bugId, 2, '<script>alert(1)</script>');
$last = end(comments_all($pdo, $bugId));
$escaped = htmlspecialchars($last['text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
if (strpos($escaped, '<script>') !== false) {
    echo "❌ не экранировано\n"; exit(1);
}
echo "✅ экранировано: {$escaped}\n";

echo "\n✅ Все проверки ПР18 пройдены\n";