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

    // Роли: customer / tester / developer / admin
    $insUser->execute(['Админ Системы', 'admin@bh.local',
        password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    $adminId = (int)$pdo->lastInsertId();

    $insUser->execute(['Иванов Алексей', 'ivanov@bh.local',
        password_hash('dev12345', PASSWORD_DEFAULT), 'developer']);
    $devId = (int)$pdo->lastInsertId();

    $insUser->execute(['Петрова Мария', 'tester@bh.local',
        password_hash('qa123456', PASSWORD_DEFAULT), 'tester']);
    $testerId = (int)$pdo->lastInsertId();

    $insUser->execute(['Сидоров Олег', 'customer@bh.local',
        password_hash('cust123', PASSWORD_DEFAULT), 'customer']);
    $customerId = (int)$pdo->lastInsertId();

    $insProj = $pdo->prepare(
        'INSERT INTO projects (name, description, owner_id) VALUES (?, ?, ?)'
    );
    $insProj->execute(['BugHunter', 'Система учёта дефектов', $adminId]);
    $bhId = (int)$pdo->lastInsertId();
    $insProj->execute(['Web Portal', 'Веб-портал компании', $devId]);
    $wpId = (int)$pdo->lastInsertId();

    $insBug = $pdo->prepare(
        'INSERT INTO bugs
         (title, description, steps, expected_result, actual_result,
          status, priority, user_id, assignee_id, project_id, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $insBug->execute([
        'Ошибка входа без пароля',
        'При пустом пароле возникает HTTP 500.',
        "1. Открыть login.php\n2. Ввести логин\n3. Нажать «Войти»",
        'Вывод сообщения валидации: «Введите пароль».',
        'Uncaught PDOException / белый экран (500).',
        'New', 'high', $customerId, null, $bhId, '2026-11-19 10:00:00',
    ]);
    $bug1 = (int)$pdo->lastInsertId();

    $insBug->execute([
        'Сбой отчёта PDF',
        'Падает формирование PDF.',
        "1. Открыть отчёты\n2. Нажать «Экспорт»",
        'PDF скачивается.',
        'Сервер возвращает 500.',
        'Confirmed', 'medium', $testerId, $devId, $bhId, '2026-11-18 11:00:00',
    ]);
    $bug2 = (int)$pdo->lastInsertId();

    $insBug->execute([
        'Неверная сумма в корзине',
        'Округление копеек.',
        "1. Добавить 3 товара\n2. Открыть корзину",
        'Сумма совпадает с чеком.',
        'Отклонение 0.01 ₽.',
        'In Progress', 'critical', $testerId, $devId, $bhId, '2026-11-17 09:00:00',
    ]);
    $bug3 = (int)$pdo->lastInsertId();

    // История переходов для демонстрации
    $insHist = $pdo->prepare(
        'INSERT INTO bug_history (bug_id, user_id, old_status, new_status, created_at)
         VALUES (?, ?, ?, ?, ?)'
    );
    $insHist->execute([$bug1, $testerId, 'New',       'Review',      '2026-11-19 10:15:00']);
    $insHist->execute([$bug1, $testerId, 'Review',    'Confirmed',   '2026-11-19 10:30:00']);
    $insHist->execute([$bug2, $testerId, 'New',       'Review',      '2026-11-18 11:15:00']);
    $insHist->execute([$bug2, $testerId, 'Review',    'Confirmed',   '2026-11-18 11:30:00']);
    $insHist->execute([$bug3, $devId,    'Confirmed', 'In Progress', '2026-11-17 12:00:00']);

    // Комментарии
    $insCmt = $pdo->prepare(
        'INSERT INTO comments (bug_id, user_id, text, created_at) VALUES (?, ?, ?, ?)'
    );
    $insCmt->execute([$bug1, $testerId, 'Воспроизводится при пустом поле пароля.',
                      '2026-11-19 10:20:00']);
    $insCmt->execute([$bug1, $devId, 'Принято, добавлю проверку trim().',
                      '2026-11-19 10:45:00']);

    $pdo->commit();
}