<?php
declare(strict_types=1);

require __DIR__ . '/../src/db.php';

$pdo = db();

$indexes = [
    'CREATE INDEX IF NOT EXISTS idx_bugs_project_id ON bugs(project_id)',
    'CREATE INDEX IF NOT EXISTS idx_bugs_status     ON bugs(status)',
    'CREATE INDEX IF NOT EXISTS idx_bugs_priority   ON bugs(priority)',
    'CREATE INDEX IF NOT EXISTS idx_bugs_user_id    ON bugs(user_id)',
    'CREATE INDEX IF NOT EXISTS idx_bugs_assignee   ON bugs(assignee_id)',
    'CREATE INDEX IF NOT EXISTS idx_bugs_created_at ON bugs(created_at)',
    'CREATE INDEX IF NOT EXISTS idx_comments_bug    ON comments(bug_id)',
];

foreach ($indexes as $sql) {
    $pdo->exec($sql);
    echo "✅ " . preg_replace('/.*idx_/', 'idx_', $sql) . "\n";
}
echo "Готово.\n";