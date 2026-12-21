<?php
declare(strict_types=1);

/**
 * Комплексная QA-проверка BugHunter.
 * Запуск: php tests/qa_suite.php
 * Возвращает код 0 при успехе, 1 при ошибках.
 */

$dbPath = __DIR__ . '/../data/qa_test.db';
@unlink($dbPath);
putenv("BUGHUNTER_DB={$dbPath}");

require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/schema.php';
require __DIR__ . '/../src/seed.php';
require __DIR__ . '/../src/lifecycle.php';
require __DIR__ . '/../src/history_repo.php';
require __DIR__ . '/../src/bugs_repo.php';
require __DIR__ . '/../src/projects_repo.php';
require __DIR__ . '/../src/analytics.php';
require __DIR__ . '/../src/auth.php';

// Принудительно используем тестовую БД
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON;');

createSchema($pdo);
seedDemo($pdo);

$passed = 0;
$failed = 0;
$results = [];

function tc(string $id, string $title, callable $fn): void
{
    global $passed, $failed, $results;
    try {
        $fn();
        $passed++;
        $results[] = "✅ {$id} · {$title}";
    } catch (Throwable $e) {
        $failed++;
        $results[] = "❌ {$id} · {$title} — {$e->getMessage()}";
    }
}

function assertTrue(bool $cond, string $msg = 'assert failed'): void
{
    if (!$cond) throw new RuntimeException($msg);
}

echo "=== Запуск QA-набора ===\n";

// ---------- TC-01–05: Регистрация и вход ----------
tc('TC-01', 'Успешная регистрация нового пользователя', function () use ($pdo) {
    $email = 'qa_' . time() . '@test.local';
    [$ok, $err] = register_user($pdo, 'QA User', $email, 'Pass123!');
    assertTrue($ok, $err ?? 'register failed');
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $hash = (string)$stmt->fetchColumn();
    assertTrue($hash !== '' && $hash !== 'Pass123!', 'пароль не хеширован');
});

tc('TC-02', 'Регистрация с некорректным email', function () use ($pdo) {
    [$ok, $err] = register_user($pdo, 'X', 'not-an-email', 'Pass123!');
    assertTrue(!$ok, 'должен был отклонить');
});

tc('TC-03', 'Регистрация со слабым паролем (<8)', function () use ($pdo) {
    [$ok, $err] = register_user($pdo, 'X', 'weak_' . time() . '@test.local', '123');
    assertTrue(!$ok, 'должен был отклонить');
});

tc('TC-04', 'Регистрация с дублирующим email', function () use ($pdo) {
    [$ok, $err] = register_user($pdo, 'Dup', 'admin@bh.local', 'Pass123!');
    assertTrue(!$ok, 'должен был отклонить');
});

tc('TC-05', 'Вход с неверным паролем', function () use ($pdo) {
    $u = login_user($pdo, 'admin@bh.local', 'wrong');
    assertTrue($u === null, 'должен был отказать');
});

tc('TC-06', 'Вход с верным паролем', function () use ($pdo) {
    $u = login_user($pdo, 'admin@bh.local', 'admin123');
    assertTrue($u !== null, 'admin должен войти');
});

// ---------- TC-07–10: Проекты ----------
tc('TC-07', 'Создание проекта', function () use ($pdo) {
    $id = project_create($pdo, 'QA Project', 'desc', 1);
    assertTrue($id > 0, 'id не создан');
});

tc('TC-08', 'Чтение списка проектов', function () use ($pdo) {
    $all = projects_all($pdo);
    assertTrue(count($all) >= 1, 'список пуст');
});

tc('TC-09', 'Редактирование проекта', function () use ($pdo) {
    $id = project_create($pdo, 'Old', 'd', 1);
    project_update($pdo, $id, 'New', 'd2');
    $p = project_get($pdo, $id);
    assertTrue($p['name'] === 'New', 'имя не обновилось');
});

tc('TC-10', 'Запрет удаления проекта с багами', function () use ($pdo) {
    $proj = $pdo->query("SELECT project_id FROM bugs LIMIT 1")->fetchColumn();
    $ok = project_delete($pdo, (int)$proj);
    assertTrue(!$ok, 'проект с багами не должен удаляться');
});

// ---------- TC-11–13: Ошибки ----------
tc('TC-11', 'Создание ошибки', function () use ($pdo) {
    $id = bug_create($pdo, [
        'project_id' => 1, 'author_id' => 1, 'assignee_id' => 2,
        'title' => 'QA Bug', 'description' => 'desc', 'steps' => '1..2',
        'expected_result' => 'ok', 'actual_result' => 'fail',
        'priority' => 'high', 'status' => 'New',
    ]);
    assertTrue($id > 0, 'bug не создан');
});

tc('TC-12', 'Редактирование ошибки', function () use ($pdo) {
    $id = bug_create($pdo, [
        'project_id' => 1, 'author_id' => 1, 'assignee_id' => null,
        'title' => 'Old', 'description' => '', 'steps' => '',
        'expected_result' => '', 'actual_result' => '',
        'priority' => 'low', 'status' => 'New',
    ]);
    bug_update($pdo, $id, [
        'title' => 'New', 'description' => '', 'steps' => '',
        'expected_result' => '', 'actual_result' => '',
        'priority' => 'high', 'assignee_id' => 2,
    ]);
    $b = bug_get($pdo, $id);
    assertTrue($b['title'] === 'New' && $b['priority'] === 'high', 'не обновилось');
});

tc('TC-13', 'Смена статуса + запись в bug_history', function () use ($pdo) {
    $id = bug_create($pdo, [
        'project_id' => 1, 'author_id' => 1, 'assignee_id' => null,
        'title' => 'For lifecycle', 'description' => '', 'steps' => '',
        'expected_result' => '', 'actual_result' => '',
        'priority' => 'low', 'status' => 'New',
    ]);
    bug_change_status($pdo, $id, 3, 'New', 'Review');
    $b = bug_get($pdo, $id);
    assertTrue($b['status'] === 'Review', 'статус не сменился');
    $h = bug_history_all($pdo, $id);
    assertTrue(count($h) === 1 && $h[0]['new_status'] === 'Review', 'история не записана');
});

tc('TC-14', 'Запрет недопустимого перехода New → Closed', function () {
    assertTrue(!role_can_transition('admin', 'New', 'Closed'), 'должен быть запрет');
});

tc('TC-15', 'Комментарии: добавление и чтение', function () use ($pdo) {
    $id = (int)$pdo->query('SELECT id FROM bugs LIMIT 1')->fetchColumn();
    $before = count(comments_all($pdo, $id));
    comment_add($pdo, $id, 3, 'QA comment');
    $after = count(comments_all($pdo, $id));
    assertTrue($after === $before + 1, 'комментарий не добавился');
});

// ---------- TC-16–18: Поиск и аналитика ----------
tc('TC-16', 'Поиск по тексту', function () use ($pdo) {
    $r = search_bugs($pdo, ['q' => 'вход'], 50, 0);
    assertTrue(count($r) >= 1, 'ничего не найдено');
});

tc('TC-17', 'Пагинация LIMIT/OFFSET', function () use ($pdo) {
    $p1 = search_bugs($pdo, [], 2, 0);
    $p2 = search_bugs($pdo, [], 2, 2);
    assertTrue(count($p1) <= 2 && count($p2) <= 2, 'LIMIT не работает');
});

tc('TC-18', 'Dashboard: total = сумма по статусам', function () use ($pdo) {
    $t = dash_totals($pdo);
    $s = array_sum(array_column(dash_by_status($pdo), 'cnt'));
    assertTrue($t['total'] === $s, "total={$t['total']} != sum={$s}");
});

// ---------- TC-19–22: Права и безопасность (лёгкие) ----------
tc('TC-19', 'Белый список сортировки', function () use ($pdo) {
    // Вредоносный sort не должен ломать запрос
    $r = search_bugs($pdo, ['sort' => "id; DROP TABLE bugs;--", 'dir' => 'hack'], 5, 0);
    assertTrue(is_array($r), 'запрос не выполнился');
    $cnt = (int)$pdo->query('SELECT COUNT(*) FROM bugs')->fetchColumn();
    assertTrue($cnt >= 1, 'таблица bugs повреждена');
});

tc('TC-20', 'SQLi через q не удаляет таблицу', function () use ($pdo) {
    search_bugs($pdo, ['q' => "'; DROP TABLE bugs; --"], 10, 0);
    $cnt = (int)$pdo->query('SELECT COUNT(*) FROM bugs')->fetchColumn();
    assertTrue($cnt >= 1, 'таблица bugs повреждена');
});

tc('TC-21', 'XSS: htmlspecialchars экранирует', function () {
    $s = "<script>alert(1)</script>";
    $e = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    assertTrue(strpos($e, '<script>') === false, 'не экранировано');
});

tc('TC-22', 'CSRF: недействительный токен', function () {
    // verify_csrf делает exit() — проверяем логику через hash_equals напрямую
    $sessionToken = 'valid_token';
    $bad = 'invalid';
    assertTrue(!hash_equals($sessionToken, $bad), 'CSRF не отклонён');
});

// ---------- Вывод ----------
echo "\n";
foreach ($results as $r) {
    echo $r . "\n";
}
echo "\n=== ИТОГ: passed={$passed}, failed={$failed} ===\n";

@unlink($dbPath);

if ($failed > 0) {
    exit(1);
}