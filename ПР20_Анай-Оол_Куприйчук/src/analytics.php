<?php
declare(strict_types=1);

function dash_totals(PDO $pdo): array
{
    return [
        'total'       => (int)$pdo->query('SELECT COUNT(*) FROM bugs')->fetchColumn(),
        'new'         => (int)$pdo->query("SELECT COUNT(*) FROM bugs WHERE status = 'New'")->fetchColumn(),
        'in_progress' => (int)$pdo->query("SELECT COUNT(*) FROM bugs WHERE status = 'In Progress'")->fetchColumn(),
        'fixed'       => (int)$pdo->query("SELECT COUNT(*) FROM bugs WHERE status = 'Fixed'")->fetchColumn(),
        'closed'      => (int)$pdo->query("SELECT COUNT(*) FROM bugs WHERE status = 'Closed'")->fetchColumn(),
        'critical'    => (int)$pdo->query("SELECT COUNT(*) FROM bugs WHERE priority = 'critical'")->fetchColumn(),
    ];
}

function dash_by_status(PDO $pdo): array
{
    return $pdo->query(
        'SELECT status, COUNT(*) AS cnt FROM bugs GROUP BY status ORDER BY cnt DESC'
    )->fetchAll();
}

function dash_by_priority(PDO $pdo): array
{
    return $pdo->query(
        'SELECT priority, COUNT(*) AS cnt FROM bugs GROUP BY priority ORDER BY cnt DESC'
    )->fetchAll();
}

function dash_by_project(PDO $pdo): array
{
    return $pdo->query(<<<'SQL'
        SELECT p.name,
               COUNT(b.id) AS total,
               SUM(CASE WHEN b.status = 'New'         THEN 1 ELSE 0 END) AS new_cnt,
               SUM(CASE WHEN b.status = 'In Progress' THEN 1 ELSE 0 END) AS prog_cnt,
               SUM(CASE WHEN b.status = 'Fixed'       THEN 1 ELSE 0 END) AS fixed_cnt,
               SUM(CASE WHEN b.status = 'Closed'      THEN 1 ELSE 0 END) AS closed_cnt
        FROM projects p
        LEFT JOIN bugs b ON b.project_id = p.id
        GROUP BY p.id
        ORDER BY total DESC
    SQL)->fetchAll();
}

function dash_avg_comments(PDO $pdo): float
{
    $sql = 'SELECT AVG(c_cnt) AS avg_comments FROM (
                SELECT b.id, COUNT(c.id) AS c_cnt
                FROM bugs b LEFT JOIN comments c ON c.bug_id = b.id
                GROUP BY b.id
            )';
    return round((float)$pdo->query($sql)->fetchColumn(), 2);
}

/** Топ-проект по числу дефектов */
function dash_top_project(PDO $pdo): ?array
{
    $row = $pdo->query(
        'SELECT p.name, COUNT(b.id) AS cnt
         FROM projects p LEFT JOIN bugs b ON b.project_id = p.id
         GROUP BY p.id ORDER BY cnt DESC LIMIT 1'
    )->fetch();
    return $row ?: null;
}

/** Процент закрытых от общего */
function dash_closed_percent(array $totals): float
{
    if ($totals['total'] === 0) {
        return 0.0;
    }
    return round(100 * $totals['closed'] / $totals['total'], 1);
}