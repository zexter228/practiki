<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/analytics.php';

require_login();
$user = current_user();
$pdo  = db();

$totals     = dash_totals($pdo);
$byStatus   = dash_by_status($pdo);
$byPriority = dash_by_priority($pdo);
$byProject  = dash_by_project($pdo);
$avgCmts    = dash_avg_comments($pdo);
$topProj    = dash_top_project($pdo);
$closedPct  = dash_closed_percent($totals);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>BugHunter · Dashboard</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header class="topbar">
    <div>Привет, <b><?= h($user['name']) ?></b>
        <span class="badge role-<?= h($user['role']) ?>"><?= h($user['role']) ?></span>
    </div>
    <div>
        <a href="/dashboard.php">Dashboard</a> ·
        <a href="/projects.php">Проекты</a> ·
        <a href="/bugs.php">Ошибки</a> ·
        <a href="/bugs_search.php">Поиск</a> ·
        <a href="/logout.php">Выход</a>
    </div>
</header>

<h1>Dashboard · Аналитика</h1>

<div class="dash-grid">
    <div class="dash-card">
        <div class="dash-label">Всего ошибок</div>
        <div class="dash-value"><?= $totals['total'] ?></div>
        <div class="dash-sub">Все проекты</div>
    </div>
    <div class="dash-card dash-new">
        <div class="dash-label">Новые (New)</div>
        <div class="dash-value"><?= $totals['new'] ?></div>
        <div class="dash-sub">Ожидают проверки</div>
    </div>
    <div class="dash-card dash-prog">
        <div class="dash-label">В работе</div>
        <div class="dash-value"><?= $totals['in_progress'] ?></div>
        <div class="dash-sub">In Progress</div>
    </div>
    <div class="dash-card dash-fixed">
        <div class="dash-label">Исправленные</div>
        <div class="dash-value"><?= $totals['fixed'] ?></div>
        <div class="dash-sub">Fixed (на тесте)</div>
    </div>
    <div class="dash-card dash-closed">
        <div class="dash-label">Закрытые</div>
        <div class="dash-value"><?= $totals['closed'] ?></div>
        <div class="dash-sub"><?= $closedPct ?> % от общего</div>
    </div>
    <div class="dash-card dash-critical">
        <div class="dash-label">Критические</div>
        <div class="dash-value"><?= $totals['critical'] ?></div>
        <div class="dash-sub">Priority: critical</div>
    </div>
</div>

<h2>Распределение по статусам</h2>
<table>
    <thead><tr><th>Статус</th><th>Количество</th></tr></thead>
    <tbody>
    <?php foreach ($byStatus as $r): ?>
        <tr>
            <td><span class="badge status-<?= strtolower(str_replace(' ', '_', $r['status'])) ?>">
                <?= h($r['status']) ?></span></td>
            <td><?= (int)$r['cnt'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<h2>Распределение по приоритетам</h2>
<table>
    <thead><tr><th>Приоритет</th><th>Количество</th></tr></thead>
    <tbody>
    <?php foreach ($byPriority as $r): ?>
        <tr>
            <td><span class="badge prio-<?= h($r['priority']) ?>"><?= h($r['priority']) ?></span></td>
            <td><?= (int)$r['cnt'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<h2>Сводка по проектам</h2>
<table>
    <thead>
    <tr>
        <th>Проект</th><th>Всего</th><th>New</th><th>In Progress</th>
        <th>Fixed</th><th>Closed</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($byProject as $p): ?>
        <tr>
            <td><?= h($p['name']) ?></td>
            <td><b><?= (int)$p['total'] ?></b></td>
            <td><?= (int)$p['new_cnt'] ?></td>
            <td><?= (int)$p['prog_cnt'] ?></td>
            <td><?= (int)$p['fixed_cnt'] ?></td>
            <td><?= (int)$p['closed_cnt'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="dash-misc">
    <p><b>Среднее число комментариев к ошибке:</b> <?= $avgCmts ?></p>
    <?php if ($topProj): ?>
        <p><b>Топ-проект по дефектам:</b> <?= h($topProj['name']) ?>
           (<?= (int)$topProj['cnt'] ?>)</p>
    <?php endif; ?>
</div>
</body>
</html>