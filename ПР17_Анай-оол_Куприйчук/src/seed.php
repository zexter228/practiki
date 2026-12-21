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
        'INSERT INTO bugs
         (title, description, steps, expected_result, actual_result,
          status, priority, user_id, assignee_id, project_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $insBug->execute([
        'Ошибка входа без пароля',
        'При пустом пароле возникает HTTP 500.',
        "1. Открыть login.php\n2. Ввести логин\n3. Нажать «Войти»",
        'Вывод сообщения валидации: «Введите пароль».',
        'Uncaught PDOException / белый экран (500).',
        'open', 'high', $qaId, $devId, $bhId,
    ]);

    $insBug->execute([
        'Сбой отчёта',
        'Падает формирование PDF.',
        "1. Открыть отчёты\n2. Нажать «Экспорт»",
        'PDF скачивается.',
        'Сервер возвращает 500.',
        'closed', 'medium', $devId, $adminId, $bhId,
    ]);

    $insBug->execute([
        'Неверная сумма в корзине',
        'Округление копеек.',
        "1. Добавить 3 товара\n2. Открыть корзину",
        'Сумма совпадает с чеком.',
        'Отклонение 0.01 ₽.',
        'in_progress', 'critical', $qaId, null, $bhId,
    ]);

    $insBug->execute([
        'Кнопка не работает',
        'На главной не реагирует «Подробнее».',
        "1. Открыть главную\n2. Кликнуть «Подробнее»",
        'Открывается модальное окно.',
        'Ничего не происходит.',
        'open', 'low', $qaId, null, $wpId,
    ]);

    $pdo->commit();
}