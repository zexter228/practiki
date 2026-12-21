<?php
declare(strict_types=1);

require_once __DIR__ . '/csrf.php';

function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'   => (int)$_SESSION['user_id'],
        'name' => (string)($_SESSION['user_name'] ?? ''),
        'role' => (string)($_SESSION['role'] ?? 'customer'),
    ];
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect('/login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['role'] ?? 'customer') !== 'admin') {
        http_response_code(403);
        exit('403 Forbidden: только для администратора');
    }
}

function can_manage_project(array $project): bool
{
    $u = current_user();
    if (!$u) return false;
    if ($u['role'] === 'admin') return true;
    return (int)($project['owner_id'] ?? 0) === $u['id'];
}

function can_edit_bug(array $bug): bool
{
    $u = current_user();
    if (!$u) return false;
    if ($u['role'] === 'admin') return true;
    return (int)($bug['user_id'] ?? 0) === $u['id'];
}

function users_all(PDO $pdo): array
{
    return $pdo->query('SELECT id, name, role FROM users ORDER BY name')->fetchAll();
}