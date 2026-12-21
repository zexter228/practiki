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
            role          TEXT    NOT NULL DEFAULT 'user'
                          CHECK (role IN ('user','admin')),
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
            status          TEXT NOT NULL DEFAULT 'open'
                            CHECK (status IN ('open','in_progress','fixed','closed')),
            priority        TEXT NOT NULL DEFAULT 'medium'
                            CHECK (priority IN ('low','medium','high','critical')),
            user_id         INTEGER NOT NULL,          -- автор (author_id)
            assignee_id     INTEGER,                   -- исполнитель
            project_id      INTEGER NOT NULL,
            created_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id)     REFERENCES users(id)    ON DELETE RESTRICT,
            FOREIGN KEY (assignee_id) REFERENCES users(id)    ON DELETE SET NULL,
            FOREIGN KEY (project_id)  REFERENCES projects(id) ON DELETE RESTRICT
        );
    SQL);

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_status   ON bugs(status);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_priority ON bugs(priority);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_project  ON bugs(project_id);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_user     ON bugs(user_id);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_bugs_assignee ON bugs(assignee_id);');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_proj_owner    ON projects(owner_id);');
}