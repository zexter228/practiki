/**
 * Поиск ошибок с фильтрами, сортировкой и пагинацией.
 * Возвращает массив строк.
 */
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

/**
 * Собирает WHERE и $params из фильтров.
 * Возвращает [array $where, array $params].
 */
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