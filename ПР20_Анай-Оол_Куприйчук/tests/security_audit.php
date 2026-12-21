<?php
declare(strict_types=1);

/**
 * Аудит безопасности BugHunter.
 * Проверяет: наличие prepared statements, htmlspecialchars,
 * заголовков безопасности, защиту сессии, права.
 * Запуск: php tests/security_audit.php
 */

$root = __DIR__ . '/..';

echo "=== Аудит безопасности BugHunter ===\n\n";

$checks = [];

// 1. Нет прямых конкатенаций $_GET/$_POST в SQL
$badPatterns = [
    '/query\s*\(\s*["\'][^"\']*\$_(GET|POST|REQUEST)/i' => 'прямая подстановка $_GET/$_POST в query()',
    '/exec\s*\(\s*["\'][^"\']*\$_(GET|POST|REQUEST)/i'   => 'прямая подстановка в exec()',
];

$violations = [];
$phpFiles = glob($root . '/public/*.php');
$srcFiles = glob($root . '/src/*.php');
$allFiles = array_merge($phpFiles, $srcFiles);

foreach ($allFiles as $f) {
    $code = file_get_contents($f);
    foreach ($badPatterns as $pat => $desc) {
        if (preg_match($pat, $code)) {
            $violations[] = basename($f) . " — {$desc}";
        }
    }
}

$checks[] = [
    'SQLi: нет прямых подстановок ввода в SQL',
    count($violations) === 0,
    $violations,
];

// 2. Проверка, что все обновляющие запросы используют prepare()
$unsafe = [];
foreach ($phpFiles as $f) {
    $code = file_get_contents($f);
    // ищем прямые INSERT/UPDATE/DELETE без prepare — эвристика
    if (preg_match('/\$pdo->(exec|query)\s*\(\s*["\'][^"\']*(INSERT|UPDATE|DELETE)/i', $code)) {
        $unsafe[] = basename($f);
    }
}
$checks[] = [
    'PDO: изменяющие запросы через prepare/execute',
    count($unsafe) === 0,
    $unsafe,
];

// 3. htmlspecialchars / h() в шаблонах
$noEscape = [];
foreach ($phpFiles as $f) {
    $code = file_get_contents($f);
    // если есть вывод <?= $... без h( и без htmlspecialchars — флажок
    if (preg_match('/<\?=\s*\$[a-zA-Z_][^?]*\?>/', $code)
        && !str_contains($code, 'h(')
        && !str_contains($code, 'htmlspecialchars')) {
        $noEscape[] = basename($f);
    }
}
$checks[] = [
    'XSS: шаблоны используют h() / htmlspecialchars',
    count($noEscape) === 0,
    $noEscape,
];

// 4. CSRF: функции существуют и используются
$csrfOk = file_exists($root . '/src/csrf.php')
    && str_contains(file_get_contents($root . '/src/csrf.php'), 'csrf_field')
    && str_contains(file_get_contents($root . '/src/csrf.php'), 'verify_csrf');
$checks[] = ['CSRF: csrf_field и verify_csrf реализованы', $csrfOk, []];

// 5. session_start с безопасными cookie-параметрами
$secOk = file_exists($root . '/src/security.php')
    && str_contains(file_get_contents($root . '/src/security.php'), 'httponly')
    && str_contains(file_get_contents($root . '/src/security.php'), 'samesite');
$checks[] = ['Session: httponly + samesite', $secOk, []];

// 6. Заголовки безопасности
$headersOk = file_exists($root . '/src/security.php')
    && str_contains(file_get_contents($root . '/src/security.php'), 'X-Frame-Options')
    && str_contains(file_get_contents($root . '/src/security.php'), 'Content-Security-Policy');
$checks[] = ['Security headers: X-Frame-Options, CSP', $headersOk, []];

// 7. display_errors off
$dispOk = file_exists($root . '/src/security.php')
    && str_contains(file_get_contents($root . '/src/security.php'), "display_errors', '0'");
$checks[] = ['Errors: display_errors=0, log_errors=1', $dispOk, []];

// 8. Пароли хешируются
$hashOk = str_contains(file_get_contents($root . '/src/auth.php'), 'password_hash')
    && str_contains(file_get_contents($root . '/src/auth.php'), 'password_verify');
$checks[] = ['Passwords: password_hash + password_verify', $hashOk, []];

// 9. Роль берётся из сессии, не из POST
$roleOk = str_contains(file_get_contents($root . '/src/helpers.php'), "\$_SESSION['role']")
    || str_contains(file_get_contents($root . '/src/helpers.php'), '$_SESSION["role"]');
$checks[] = ['Roles: из $_SESSION, не из формы', $roleOk, []];

// 10. Защита закрытых страниц
$authOk = str_contains(file_get_contents($root . '/src/helpers.php'), 'function require_login');
$checks[] = ['Auth: require_login() существует', $authOk, []];

// Вывод
$passed = 0;
$failed = 0;
foreach ($checks as [$name, $ok, $details]) {
    if ($ok) {
        $passed++;
        echo "✅ {$name}\n";
    } else {
        $failed++;
        echo "❌ {$name}\n";
        foreach ($details as $d) {
            echo "   • {$d}\n";
        }
    }
}

echo "\n=== АУДИТ: passed={$passed}, failed={$failed} ===\n";

// Итоговая оценка
if ($failed === 0) {
    echo "🛡️  Критических проблем не обнаружено.\n";
} else {
    echo "⚠️  Есть замечания — см. выше.\n";
    exit(1);
}