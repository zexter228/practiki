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
            JOIN users u    ON u.id = b.user_id
            LEFT JOIN users s ON s.id = b.assignee_id
            WHERE 1=1';
    $params = [];

    if (!empty($filters['project_id'])) {
        $sql .= ' AND b.project_id = :pid';
        $params[':pid'] = (int)$filters['project_id'];
    }
    if (!empty($filters['status'])) {
        $sql .= ' AND b.status = :st';
        $params[':st'] = $filters['status'];
    }
    if (!empty($filters['priority'])) {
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
        ':asg'    => $data['assignee_id'] ?? null,
        ':title'  => $data['title'],
        ':desc'   => $data['description'] ?? '',
        ':steps'  => $data['steps'] ?? '',
        ':exp'    => $data['expected_result'] ?? '',
        ':act'    => $data['actual_result'] ?? '',
        ':prio'   => $data['priority'] ?? 'medium',
        ':status' => $data['status'] ?? 'New',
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
        ':desc'  => $data['description'] ?? '',
        ':steps' => $data['steps'] ?? '',
        ':exp'   => $data['expected_result'] ?? '',
        ':act'   => $data['actual_result'] ?? '',
        ':prio'  => $data['priority'] ?? 'medium',
        ':asg'   => $data['assignee_id'] ?? null,
        ':id'    => $id,
    ]);
}

function bug_set_status(PDO $pdo, int $id, string $status): void
{
    $stmt = $pdo->prepare('UPDATE bugs SET status = :st WHERE id = :id');
    $stmt->execute([':st' => $status, ':id' => $id]);
}

function search_bugs(PDO $pdo, array $f, int $limit, int $offset): array
{
    $allowedSort = [
        'date'     => 'b.created_at',
        'priority' => 'b.priority',
        'status'   => 'b.status',
        'title'    => 'b.title',
    ];
    $sortKey = $f['sort'] ?? 'date';
    $sortCol = $allowedSort[$sortKey] ?? 'b.created_at';
    $dir     = (($f['dir'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';

    [$where, $params] = _build_bug_where($f);

    $sql = 'SELECT b.id, b.title, b.priority, b.status, b.created_at,
                   p.name AS project_name,
                   u.name AS author_name,
                   s.name AS assignee_name
            FROM bugs b
            JOIN projects p ON p.id = b.project_id
            JOIN users u    ON u.id = b.user_id
            LEFT JOIN users s ON s.id = b.assignee_id';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= " ORDER BY {$sortCol} {$dir} LIMIT :lim OFFSET :off";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function count_bugs(PDO $pdo, array $f): int
{
    [$where, $params] = _build_bug_where($f);

    $sql = 'SELECT COUNT(*) FROM bugs b';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function _build_bug_where(array $f): array
{
    $where  = [];
    $params = [];

    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(b.title LIKE :q OR b.description LIKE :q OR b.steps LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    $pid = (int)($f['project_id'] ?? 0);
    if ($pid > 0) {
        $where[] = 'b.project_id = :pid';
        $params[':pid'] = $pid;
    }

    $status = (string)($f['status'] ?? '');
    $allowedStatus = ['New','Review','Confirmed','In Progress','Fixed','Closed','Rejected'];
    if ($status !== '' && in_array($status, $allowedStatus, true)) {
        $where[] = 'b.status = :st';
        $params[':st'] = $status;
    }

    $priority = (string)($f['priority'] ?? '');
    $allowedPrio = ['low','medium','high','critical'];
    if ($priority !== '' && in_array($priority, $allowedPrio, true)) {
        $where[] = 'b.priority = :pr';
        $params[':pr'] = $priority;
    }

    $author = (int)($f['author_id'] ?? 0);
    if ($author > 0) {
        $where[] = 'b.user_id = :aid';
        $params[':aid'] = $author;
    }

    $assignee = (int)($f['assignee_id'] ?? 0);
    if ($assignee > 0) {
        $where[] = 'b.assignee_id = :asg';
        $params[':asg'] = $assignee;
    }

    $dateFrom = (string)($f['date_from'] ?? '');
    if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
        $where[] = 'b.created_at >= :df';
        $params[':df'] = $dateFrom . ' 00:00:00';
    }

    $dateTo = (string)($f['date_to'] ?? '');
    if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
        $where[] = 'b.created_at <= :dt';
        $params[':dt'] = $dateTo . ' 23:59:59';
    }

    return [$where, $params];
}