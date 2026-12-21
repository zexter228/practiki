<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(?string $token): void
{
    if (empty($_SESSION['_csrf']) || !is_string($token)
        || !hash_equals($_SESSION['_csrf'], $token)) {
        http_response_code(400);
        exit('400 Bad Request: недействительный CSRF-токен');
    }
}