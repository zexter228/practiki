<?php
declare(strict_types=1);

/** Сменить статус атомарно с записью в bug_history */
function bug_change_status(PDO $pdo, int $bugId, int $userId,
                           string $oldStatus, string $newStatus): void
{
    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare(
            'UPDATE bugs SET status = :s, updated_at = datetime("now") WHERE id = :id'
        );
        $upd->execute([':s' => $newStatus, ':id' => $bugId]);

        $hist = $pdo->prepare(
            'INSERT INTO bug_history (bug_id, user_id, old_status, new_status)
             VALUES (:bid, :uid, :old, :new)'
        );
        $hist->execute([
            ':bid' => $bugId, ':uid' => $userId,
            ':old' => $oldStatus, ':new' => $newStatus,
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function bug_history_all(PDO $pdo, int $bugId): array
{
    $stmt = $pdo->prepare(
        'SELECT h.old_status, h.new_status, h.created_at,
                u.name AS user_name, u.role AS user_role
         FROM bug_history h
         JOIN users u ON u.id = h.user_id
         WHERE h.bug_id = :id
         ORDER BY h.created_at ASC, h.id ASC'
    );
    $stmt->execute([':id' => $bugId]);
    return $stmt->fetchAll();
}

function comments_all(PDO $pdo, int $bugId): array
{
    $stmt = $pdo->prepare(
        'SELECT c.id, c.text, c.created_at,
                u.name AS author_name, u.role AS author_role
         FROM comments c
         JOIN users u ON u.id = c.user_id
         WHERE c.bug_id = :id
         ORDER BY c.created_at ASC, c.id ASC'
    );
    $stmt->execute([':id' => $bugId]);
    return $stmt->fetchAll();
}

function comment_add(PDO $pdo, int $bugId, int $userId, string $text): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO comments (bug_id, user_id, text, created_at)
         VALUES (:bid, :uid, :txt, datetime("now"))'
    );
    $stmt->execute([':bid' => $bugId, ':uid' => $userId, ':txt' => $text]);
    return (int)$pdo->lastInsertId();
}