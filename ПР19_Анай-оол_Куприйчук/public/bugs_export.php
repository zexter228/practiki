<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/bugs_repo.php';

require_login();
$pdo = db();

$f = [
    'q'          => trim((string)($_GET['q'] ?? '')),
    'project_id' => (int)($_GET['project_id'] ?? 0),
    'status'     => (string)($_GET['status'] ?? ''),
    'priority'   => (string)($_GET['priority'] ?? ''),
    'author_id'  => (int)($_GET['author_id'] ?? 0),
    'assignee_id'=> (int)($_GET['assignee_id'] ?? 0),
    'sort'       => (string)($_GET['sort'] ?? 'date'),
    'dir'        => ((string)($_GET['dir'] ?? 'desc') === 'asc') ? 'asc' : 'desc',
];

$bugs = search_bugs($pdo, $f, 1000, 0);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="bughunter_bugs_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');
// BOM для Excel
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, ['ID','Заголовок','Проект','Автор','Исполнитель','Приоритет','Статус','Создан'], ';');
foreach ($bugs as $b) {
    fputcsv($out, [
        $b['id'], $b['title'], $b['project_name'], $b['author_name'],
        $b['assignee_name'] ?: '', $b['priority'], $b['status'], $b['created_at'],
    ], ';');
}
fclose($out);
exit;