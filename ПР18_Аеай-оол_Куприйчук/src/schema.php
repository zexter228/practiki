<?php
declare(strict_types=1);

function createSchema(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS users (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            name          TEXT    NOT NULL,
            email         TEXT    NOT NULL UNIQUE,
            password_hash TEXT    NOT NULL,
            role          TEXT    NOT NULL DEFAULT 'customer'
                          CHECK (role IN ('customer','tester','developer','admin')),
            created_at    TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
    SQL);

    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS projects (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            name        TEXT NOT NULL,
            description TEXT,
            created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            owner_id    INTEGER,
            FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL
        );
    SQL);

    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS bugs (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            title           TEXT NOT NULL,
            description     TEXT,
            steps           TEXT,
            expected_result TEXT,
            actual_result   TEXT,
            status          TEXT NOT NULL DEFAULT 'New'
                            CHECK (status IN ('New','Review','Confirmed',
                                              'In Progress','Fixed',
                                              'Closed','Rejected')),
            priority        TEXT NOT NULL DEFAULT 'medium'
                            CHECK (priority IN ('low','medium','high','critical')),
            user_id         INTEGER NOT NULL,
            assignee_id     INTEGER,
            project_id      INTEGER NOT NULL,
            created_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      TEXT,
            FOREIGN KEY (user_id)     REFERENCES users(id)    ON DELETE RESTRICT,
            FOREIGN KEY (assignee_id) REFERENCES users(id)    ON DELETE SET NULL,
            FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE RESTRICT
        );
    SQL);

    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS comments (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            bug_id      INTEGER NOT NULL,
            user_id     INTEGER NOT NULL,
            text        TEXT    NOT NULL,
            created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (bug_id)  REFERENCES bugs(id)  ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        );
    SQL);

    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS bug_history (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            bug_id      INTEGER NOT NULL,
            user_id     INTEGER NOT NULL,
            old_status  TEXT    NOT NULL,
            new_status  TEXT    NOT NULL,
            created_at  TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (bug_id)  REFERENCES bugs(id)  ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        );
    SQL);

    // индексы
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_status   ON bugs(status);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_priority ON bugs(priority);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_project  ON bugs(project_id);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_user     ON bugs(user_id);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_comments_bug  ON comments(bug_id);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_history_bug   ON bug_history(bug_id);');
}