<?php
declare(strict_types=1);

function projects_all(PDO $pdo): array
{
    return $pdo->query(
        'SELECT p.id, p.name, p.description, p.created_at, p.owner_id,
                COALESCE(u.name, "—") AS author, COALESCE(u.role, "guest") AS author_role
         FROM projects p
         LEFT JOIN users u ON u.id = p.owner_id
         ORDER BY p.created_at DESC, p.id DESC'
    )->fetchAll();
}

function project_get(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT p.*, COALESCE(u.name, "—") AS author
         FROM projects p
         LEFT JOIN users u ON u.id = p.owner_id
         WHERE p.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function project_create(PDO $pdo, string $name, string $desc, int $ownerId): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO projects (name, description, created_at, owner_id)
         VALUES (:name, :desc, datetime("now"), :owner)'
    );
    $stmt->execute([':name' => $name, ':desc' => $desc, ':owner' => $ownerId]);
    return (int)$pdo->lastInsertId();
}

function project_update(PDO $pdo, int $id, string $name, string $desc): void
{
    $stmt = $pdo->prepare(
        'UPDATE projects SET name = :name, description = :desc WHERE id = :id'
    );
    $stmt->execute([':name' => $name, ':desc' => $desc, ':id' => $id]);
}

/** Сколько багов привязано к проекту */
function project_bugs_count(PDO $pdo, int $id): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bugs WHERE project_id = :id');
    $stmt->execute([':id' => $id]);
    return (int)$stmt->fetchColumn();
}

/** Удаление: false если есть баги */
function project_delete(PDO $pdo, int $id): bool
{
    if (project_bugs_count($pdo, $id) > 0) {
        return false;
    }
    $stmt = $pdo->prepare('DELETE FROM projects WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return true;
}