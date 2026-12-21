<?php
declare(strict_types=1);

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

/** Текущий пользователь из сессии или null */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'   => (int)$_SESSION['user_id'],
        'name' => (string)($_SESSION['user_name'] ?? ''),
        'role' => (string)($_SESSION['role'] ?? 'user'),
    ];
}

/** Закрытая страница: если не вошёл — на login */
function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('/login.php');
    }
}

/** Только для admin */
function require_admin(): void
{
    require_login();
    if (($_SESSION['role'] ?? 'user') !== 'admin') {
        http_response_code(403);
        exit('403 Forbidden: только для администратора');
    }
}