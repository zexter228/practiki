<?php
declare(strict_types=1);

function bugs_all(PDO $pdo, array $filters = []): array
{
    $sql = 'SELECT b.id, b.title, b.priority, b.status, b.created_at,
                   p.name AS project_name,
                   u.name AS author_name,
                   s.name AS assignee_name
            FROM bugs b
            JOIN projects p ON p.id = b.project_id
            JOIN users u ON u.id = b.user_id
            LEFT JOIN users s ON s.id = b.assignee_id
            WHERE 1=1';
    $params = [];

    if (!empty($filters['project_id'])) {
        $sql .= ' AND b.project_id = :pid';
        $params[':pid'] = (int)$filters['project_id'];
    }
    if (!empty($filters['status']) && in_array($filters['status'],
        ['open','in_progress','fixed','closed'], true)) {
        $sql .= ' AND b.status = :st';
        $params[':st'] = $filters['status'];
    }
    if (!empty($filters['priority']) && in_array($filters['priority'],
        ['low','medium','high','critical'], true)) {
        $sql .= ' AND b.priority = :pr';
        $params[':pr'] = $filters['priority'];
    }

    $sql .= ' ORDER BY b.created_at DESC, b.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function bug_get(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT b.*,
                p.name AS project_name,
                a.name AS author_name,
                s.name AS assignee_name
         FROM bugs b
         JOIN projects p ON p.id = b.project_id
         JOIN users a    ON a.id = b.user_id
         LEFT JOIN users s ON s.id = b.assignee_id
         WHERE b.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function bug_create(PDO $pdo, array $data): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO bugs
         (project_id, user_id, assignee_id, title, description,
          steps, expected_result, actual_result, priority, status)
         VALUES
         (:pid, :aid, :asg, :title, :desc,
          :steps, :exp, :act, :prio, :status)'
    );
    $stmt->execute([
        ':pid'    => $data['project_id'],
        ':aid'    => $data['author_id'],
        ':asg'    => $data['assignee_id'],
        ':title'  => $data['title'],
        ':desc'   => $data['description'],
        ':steps'  => $data['steps'],
        ':exp'    => $data['expected_result'],
        ':act'    => $data['actual_result'],
        ':prio'   => $data['priority'],
        ':status' => $data['status'] ?? 'open',
    ]);
    return (int)$pdo->lastInsertId();
}

function bug_update(PDO $pdo, int $id, array $data): void
{
    $stmt = $pdo->prepare(
        'UPDATE bugs SET
            title = :title, description = :desc, steps = :steps,
            expected_result = :exp, actual_result = :act,
            priority = :prio, assignee_id = :asg
         WHERE id = :id'
    );
    $stmt->execute([
        ':title' => $data['title'],
        ':desc'  => $data['description'],
        ':steps' => $data['steps'],
        ':exp'   => $data['expected_result'],
        ':act'   => $data['actual_result'],
        ':prio'  => $data['priority'],
        ':asg'   => $data['assignee_id'],
        ':id'    => $id,
    ]);
}

function bug_set_status(PDO $pdo, int $id, string $status): void
{
    $stmt = $pdo->prepare('UPDATE bugs SET status = :st WHERE id = :id');
    $stmt->execute([':st' => $status, ':id' => $id]);
}