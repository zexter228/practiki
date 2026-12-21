# Сценарий демонстрации BugHunter (5–7 минут)

## Подготовка
```bash
rm -f data/bughunter.db
php scripts/init_db.php
php scripts/check_env.php
php tests/qa_suite.php
php tests/security_audit.php
php -S localhost:8000 -t public