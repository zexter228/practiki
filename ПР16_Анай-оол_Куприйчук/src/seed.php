<?php
declare(strict_types=1);

function seedDemo(PDO $pdo): void
{
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
        return;
    }

    $pdo->beginTransaction();

    $insUser = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
    );

    $insUser->execute(['Админ Системы', 'admin@bh.local',
                       password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    $adminId = (int)$pdo->lastInsertId();

    $insUser->execute(['Иванов Алексей', 'ivanov@bh.local',
                       password_hash('dev12345', PASSWORD_DEFAULT), 'user']);
    $devId = (int)$pdo->lastInsertId();

    $insUser->execute(['Петрова Мария', 'tester@bh.local',
                       password_hash('qa123456', PASSWORD_DEFAULT), 'user']);
    $qaId = (int)$pdo->lastInsertId();

    $insProj = $pdo->prepare(
        'INSERT INTO projects (name, description, owner_id) VALUES (?, ?, ?)'
    );
    $insProj->execute(['BugHunter', 'Система учёта дефектов', $adminId]);
    $bhId = (int)$pdo->lastInsertId();

    $insProj->execute(['Web Portal', 'Веб-портал компании', $devId]);
    $wpId = (int)$pdo->lastInsertId();

    $insProj->execute(['Mobile App', 'Мобильное приложение', $qaId]);
    $maId = (int)$pdo->lastInsertId();

    $insBug = $pdo->prepare(
        'INSERT INTO bugs (title, description, status, priority, user_id, project_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insBug->execute(['Ошибка входа',   'HTTP 500 при пустом пароле', 'open',        'high',     $qaId,  $bhId]);
    $insBug->execute(['Сбой отчёта',    'Падает формирование PDF',    'closed',      'medium',   $devId, $bhId]);
    $insBug->execute(['Неверная сумма', 'Округление в корзине',       'in_progress', 'critical', $qaId,  $bhId]);

    $pdo->commit();
}