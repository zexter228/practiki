# Практики · 09.02.07 «Информационные системы и программирование»

Учебный проект **BugHunter** — система учёта дефектов ПО (bug tracking system).
Практические работы охватывают полный цикл: от анализа предметной области и проектирования БД до PHP-приложения (SQLite + PDO), тестирования и аудита безопасности.

---

## 📚 Содержание

| ПР | Тема | Стек | Папка |
|---|---|---|---|
| ПР13 | Анализ предметной области и проектирование ИС | Python, SQLite | `ПР13_Анай-оол_Куприйчук/` |
| ПР14 | Реляционная БД + подключение PHP к SQLite через PDO | PHP 8, SQLite, PDO | `ПР14_.../` |
| ПР15 | Регистрация и авторизация пользователей | PHP, сессии, `password_hash` | `ПР15_.../` |
| ПР16 (№4) | Модуль управления проектами (CRUD) | PHP, CSRF, роли | `ПР16_.../` |
| ПР17 (№5) | Модуль регистрации и управления ошибками | PHP, PDO, валидация | `ПР17_.../` |
| ПР18 (№6) | Жизненный цикл ошибок, комментарии, история | PHP, транзакции PDO | `ПР18_.../` |
| ПР19 (№7) | Поиск, фильтрация, аналитика (Dashboard) | PHP, SQL-агрегаты | `ПР19_.../` |
| ПР20 (№8) | Комплексное тестирование и аудит ИБ | PHP, QA-скрипты | `ПР20_.../` |

---

## 🧩 Что такое BugHunter

**BugHunter** — веб-система для учёта и управления дефектами программного обеспечения. Позволяет:
- регистрировать проекты и ошибки;
- назначать исполнителей и отслеживать статусы;
- комментировать и вести историю изменений;
- искать, фильтровать и анализировать данные;
- разграничивать права по ролям (`customer`, `tester`, `developer`, `admin`).

Архитектура: **браузер → PHP 8 → PDO → SQLite**.

---

## 🚀 Быстрый старт (финальная версия — ПР20)

```bash
cd ПР20_Анай-Оол_Куприйчук

# 1. Проверить окружение (PHP 8+, pdo_sqlite, права data/)
php scripts/check_env.php

# 2. Создать БД с нуля (схема + демо-данные)
rm -f data/bughunter.db
php scripts/init_db.php

# 3. Прогнать QA-набор (22 тест-кейса)
php tests/qa_suite.php

# 4. Аудит безопасности (10 проверок)
php tests/security_audit.php

# 5. Запустить веб-сервер
php -S localhost:8000 -t public
```

Откройте в браузере: **http://localhost:8000/login.php**

---

## 👤 Тестовые учётные записи

| Роль | Email | Пароль | Возможности |
|---|---|---|---|
| **admin** | `admin@bh.local` | `admin123` | всё: проекты, ошибки, статусы, удаление |
| **developer** | `ivanov@bh.local` | `dev12345` | `Confirmed → In Progress → Fixed`, правка своих багов |
| **tester** | `tester@bh.local` | `qa123456` | `New → Review → Confirmed/Rejected`, `Fixed → Closed/In Progress` |
| **customer** | `customer@bh.local` | `cust123` | создание ошибок, просмотр, комментарии |

---

## 🗂️ Структура финального проекта (ПР20)

```
ПР20_Анай-Оол_Куприйчук/
├── data/
│   └── bughunter.db              # БД SQLite (создаётся init_db.php)
├── public/                       # веб-корень (docroot)
│   ├── index.php                 # редирект на dashboard
│   ├── login.php / register.php / logout.php
│   ├── projects.php / project_view.php / project_create.php / project_edit.php / project_delete.php
│   ├── bugs.php / bug_create.php / bug_view.php / bug_edit.php / bug_status.php
│   ├── comment_add.php
│   ├── bugs_search.php           # поиск + фильтры + пагинация + экспорт CSV
│   ├── bugs_export.php
│   ├── dashboard.php             # аналитика
│   └── style.css
├── src/
│   ├── bootstrap.php             # единая точка входа (security + db + helpers + auth + csrf + flash)
│   ├── security.php              # заголовки, безопасная сессия, обработчик ошибок
│   ├── db.php                    # PDO + PRAGMA foreign_keys = ON
│   ├── schema.php / seed.php
│   ├── auth.php / csrf.php / flash.php / helpers.php
│   ├── lifecycle.php             # карта переходов статусов + права ролей
│   ├── history_repo.php          # bug_history + comments (транзакции)
│   ├── projects_repo.php / bugs_repo.php
│   ├── analytics.php / pagination.php
├── scripts/
│   ├── init_db.php
│   ├── check_env.php
│   ├── migrate_owner_id.php
│   ├── migrate_bugs_fields.php
│   ├── migrate_lifecycle.php
│   └── migrate_indexes.php
├── tests/
│   ├── qa_suite.php              # 22 тест-кейса
│   ├── security_audit.php        # 10 проверок ИБ
│   ├── test_lifecycle.php
│   ├── test_search_analytics.php
│   ├── test_bugs.php / test_projects.php / test_auth.php / test_db.php
├── docs/
│   ├── test_plan.md
│   ├── demo_script.md
│   ├── report_outline.md
│   └── security_table.md
├── .htaccess
├── CHANGELOG.md
└── README.md
```

---

## 🧭 Модули и функции (кратко)

| Модуль | Ключевые функции | Файлы |
|---|---|---|
| **Аутентификация** | `register_user()`, `login_user()`, `auth_login()`, `auth_logout()`, `require_login()`, `require_admin()` | `src/auth.php`, `src/helpers.php` |
| **Проекты** | `projects_all()`, `project_get()`, `project_create()`, `project_update()`, `project_delete()`, `can_manage_project()` | `src/projects_repo.php` |
| **Ошибки** | `bugs_all()`, `bug_get()`, `bug_create()`, `bug_update()`, `bug_set_status()`, `can_edit_bug()` | `src/bugs_repo.php` |
| **Жизненный цикл** | `status_transitions()`, `role_can_transition()`, `available_transitions()` | `src/lifecycle.php` |
| **История и комментарии** | `bug_change_status()` (транзакция), `bug_history_all()`, `comments_all()`, `comment_add()` | `src/history_repo.php` |
| **Поиск и фильтры** | `search_bugs()`, `count_bugs()`, `_build_bug_where()`, `pagination_links()` | `src/bugs_repo.php`, `src/pagination.php` |
| **Аналитика** | `dash_totals()`, `dash_by_status()`, `dash_by_priority()`, `dash_by_project()`, `dash_avg_comments()`, `dash_top_project()`, `dash_closed_percent()` | `src/analytics.php` |
| **Безопасность** | `security_init()`, `csrf_token()`, `csrf_field()`, `verify_csrf()`, `h()` | `src/security.php`, `src/csrf.php`, `src/helpers.php` |

---

## 🔄 Жизненный цикл ошибки

```
New ──► Review ──► Confirmed ──► In Progress ──► Fixed ──► Closed
          │                                          ▲  │
          ▼                                          │  ▼
       Rejected                              In Progress (возврат)
```

| Роль | Разрешённые переходы |
|---|---|
| **customer** | — (просмотр, комментарии) |
| **tester** | `New→Review`, `Review→Confirmed/Rejected`, `Fixed→Closed/In Progress` |
| **developer** | `Confirmed→In Progress`, `In Progress→Fixed` |
| **admin** | все допустимые переходы |

---

## 🛡️ Безопасность

| Угроза | Защита |
|---|---|
| SQL Injection | PDO prepared statements, белый список сортировки, `FILTER_VALIDATE_INT` |
| XSS | `h()` → `htmlspecialchars(ENT_QUOTES, 'UTF-8')` во всём выводе |
| CSRF | `csrf_field()` + `verify_csrf()` (`hash_equals`) в POST-формах |
| Обход авторизации | `require_login()` в начале защищённых страниц |
| Повышение привилегий | роль из `$_SESSION['role']`, `require_admin()`, `role_can_transition()` |
| Подмена владельца/автора | `owner_id` / `author_id` — только из `$_SESSION['user_id']` |
| Пароли | `password_hash()`, `password_verify()`, `password_needs_rehash()` |
| Сессия | `session_regenerate_id(true)`, `httponly`, `samesite=Lax` |
| Утечка ошибок | `display_errors=0`, `error_log`, нейтральный `500` |
| Заголовки | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `CSP`, `Referrer-Policy` |
| Целостность | FK `ON DELETE RESTRICT`, запрет удаления проекта с ошибками |
| Аудит | `bug_history` только INSERT, транзакция с `UPDATE` |

Подробная таблица — в `docs/security_table.md`.

---

## 🧪 Тестирование

| Скрипт | Что проверяет | Команда |
|---|---|---|
| `tests/qa_suite.php` | 22 тест-кейса: регистрация, вход, проекты, ошибки, статусы, комментарии, поиск, аналитика, безопасность | `php tests/qa_suite.php` |
| `tests/security_audit.php` | 10 статических проверок ИБ (SQLi, XSS, CSRF, сессия, заголовки, пароли, роли) | `php tests/security_audit.php` |
| `tests/test_lifecycle.php` | карта переходов, роли, транзакция, история, XSS | `php tests/test_lifecycle.php` |
| `tests/test_search_analytics.php` | поиск, фильтры, сортировка, пагинация, Dashboard | `php tests/test_search_analytics.php` |

Ожидаемый результат финального QA:
```
ИТОГ: passed=22, failed=0
АУДИТ: passed=10, failed=0
🛡️  Критических проблем не обнаружено.
```

---

## 🖥️ Как пользоваться веб-интерфейсом

После входа (`admin@bh.local / admin123`):

| Раздел | URL | Что там |
|---|---|---|
| Dashboard | `/dashboard.php` | 6 метрик, распределения, сводка по проектам |
| Проекты | `/projects.php` | список, создание, редактирование, удаление |
| Ошибки | `/bugs.php` | список ошибок с фильтрами |
| Поиск | `/bugs_search.php` | текстовый поиск + фильтры + сортировка + пагинация + CSV |
| Карточка ошибки | `/bug_view.php?id=1` | описание, шаги, комментарии, история, смена статуса |
| Создать ошибку | `/bug_create.php` | форма регистрации дефекта |

---

## 📝 Сценарий демонстрации (5–7 минут)

1. Войти `tester@bh.local / qa123456`.
2. Открыть `/bug_view.php?id=1` → сменить статус `New → Review` → в истории появилась запись.
3. Выйти, войти `ivanov@bh.local / dev12345` → попытаться открыть `/project_edit.php?id=1` (чужой) → **403 Forbidden**.
4. Выйти, войти `admin@bh.local / admin123` → `/project_delete.php?id=1` (3 бага) → «Удаление запрещено»; `/project_delete.php?id=3` (0 багов) → удалён.
5. `/bugs_search.php?q=вход` → 1+ результат; `?q='; DROP TABLE bugs; --` → таблица цела.
6. В комментарий вставить `<script>alert(1)</script>` → отображается как текст.
7. `/dashboard.php` → сверить total с суммой по статусам.

---

## 🧰 Требования

- **PHP 8.0+** (расширения: `pdo`, `pdo_sqlite`, `session`, `mbstring`)
- **SQLite 3** (входит в PHP)
- Для ПР13 (Python-прототип): Python 3.9+, `pytest`

Проверка окружения:
```bash
php scripts/check_env.php
```

Установка `pdo_sqlite`, если нет:
```bash
# Fedora / RHEL
sudo dnf install php-pdo php-sqlite3
# Debian / Ubuntu
sudo apt install php-sqlite3
```

---

## 📦 Дополнительные материалы

- `docs/test_plan.md` — 22 тест-кейса с шагами и ожидаемыми результатами.
- `docs/demo_script.md` — пошаговая демонстрация проекта.
- `docs/report_outline.md` — структура отчёта DOCX (10 разделов).
- `docs/security_table.md` — расширенная таблица безопасности (20 угроз).
- `CHANGELOG.md` — история изменений по практикам.

---

## 📜 Лицензия и авторство

Учебный проект. Специальность **09.02.07** «Информационные системы и программирование», 3 курс.
Автор: **Анай-оол Куприйчук** (`zexter228`).
