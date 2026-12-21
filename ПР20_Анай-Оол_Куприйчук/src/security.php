<?php
declare(strict_types=1);

/**
 * Заголовки безопасности + безопасная сессия + обработка ошибок.
 * Подключать в начале каждого скрипта (или через bootstrap.php).
 */
function security_init(bool $startSession = true): void
{
    // 1. Заголовки безопасности
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        // Базовая CSP: только self, без inline-скриптов
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; form-action 'self'");
    }

    // 2. Безопасная сессия
    if ($startSession && session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            // 'secure' => true,  // включить при HTTPS
        ]);
        session_start();
    }

    // 3. Никаких трассировок в браузер
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../data/php_errors.log');

    // 4. Глобальный обработчик исключений: лог + нейтральный ответ
    set_exception_handler(function (Throwable $e): void {
        error_log('[BugHunter] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        http_response_code(500);
        if (PHP_SAPI !== 'cli') {
            echo '500 Internal Server Error. Попробуйте позже.';
        } else {
            echo "ERROR: " . $e->getMessage() . "\n";
        }
        exit(1);
    });
}