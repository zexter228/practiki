<?php
declare(strict_types=1);

function seedDemo(PDO $pdo): void
{
    // Идемпотентно: если пользователи уже есть — пропускаем
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $pdo->beginTransaction();

    $insUser = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
    );
    $insUser->execute(['Иванов Алексей', 'ivanov@bh.local', password_hash('dev123', PASSWORD_DEFAULT)]);
    $devId = (int)$pdo->lastInsertId();

    $insUser->execute(['Петрова Мария', 'tester@bh.local', password_hash('qa123', PASSWORD_DEFAULT)]);
    $qaId = (int)$pdo->lastInsertId();

    $insProj = $pdo->prepare(
        'INSERT INTO projects (name, description) VALUES (?, ?)'
    );
    $insProj->execute(['BugHunter', 'Система учёта дефектов']);
    $projId = (int)$pdo->lastInsertId();

    $insBug = $pdo->prepare(
        'INSERT INTO bugs (title, description, status, priority, user_id, project_id)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insBug->execute(['Ошибка входа',   'HTTP 500 при пустом пароле', 'open',        'high',     $qaId,  $projId]);
    $insBug->execute(['Сбой отчёта',    'Падает формирование PDF',    'closed',      'medium',   $devId, $projId]);
    $insBug->execute(['Неверная сумма', 'Округление в корзине',       'in_progress', 'critical', $qaId,  $projId]);

    $pdo->commit();
}