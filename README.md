# Admin Polls — вариант 7

Laravel 12, PHP 8.2+, MySQL 8.
Вариант: код ссылки — 12 символов `[a-f0-9]`, часовой пояс `Asia/Bishkek`, порог 2 с на вопрос,
дополнительная функция **G — автозакрытие и автопубликация по расписанию**.

## Запуск на Windows (OSPanel)

Создайте базу `admin_polls` (MySQL 8) и запустите `setup.bat` из консоли OSPanel.
Скрипт проверит файлы, создаст `.env`, развернёт базу и запустит сервер.
Для `php artisan test` нужна ещё база `admin_polls_test`.

## Запуск вручную

Нужны PHP 8.2+ (расширения mbstring, xml, pdo_mysql, curl, zip), Composer и MySQL 8.

```sql
CREATE DATABASE admin_polls CHARACTER SET utf8mb4;
CREATE DATABASE admin_polls_test CHARACTER SET utf8mb4;
CREATE USER 'polls'@'localhost' IDENTIFIED BY 'secret';
GRANT ALL ON admin_polls.* TO 'polls'@'localhost';
GRANT ALL ON admin_polls_test.* TO 'polls'@'localhost';
```

```bash
composer install
cp .env.example .env        # при необходимости поправьте доступ к БД
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve           # http://localhost:8000/admin
php artisan schedule:work   # во втором терминале: задачи по расписанию
```

`APP_URL` должен совпадать с адресом сайта. На сервере вместо `schedule:work` — cron:
`* * * * * php /path/artisan schedule:run`.

| Роль | Логин | Пароль |
|---|---|---|
| Администратор | admin | toor |
| Аналитик | analyst | an@lyst-2026 |

## Команды

```bash
php artisan test                            # тесты на базе admin_polls_test
php artisan polls:auto-status               # автозакрытие и автопубликация вручную
php artisan polls:fake-responses 2 50000    # случайные ответы для опроса 2
```

## API

Токен создаётся на странице «API-токены» и показывается один раз.

```bash
curl -H "Authorization: Bearer <токен>" http://localhost:8000/api/polls/1/stats
```

401 — нет токена или он отозван; 404 — опроса нет или он удалён; 429 — больше 60 запросов в минуту.
Если средних/медианных значений нет (никто не ответил), возвращается `0`.

## Структура

- `app/Services` — бизнес-логика: опросы, ссылки, прохождение, статистика, CSV
- `app/Http/Requests` — валидация; `app/Policies` и Gate `manage` — права
- `app/Observers/AuditObserver.php` — журнал действий
- `tests/Feature` — feature-тесты
- `db-dump.sql`, `ERD_scheme.png`, `DECISIONS.md`, `AI_USAGE.md`

## Принятые допущения

- Аналитику доступны только разделы из задания: опросы, ответы, статистика, журнал, CSV.
  Категории, ссылки и токены — 403.
- Удалённые ссылки хранятся с `deleted_at`: код не выдаётся повторно, ответы не теряются.
- Отправка без действующего токена формы не сохраняется (возврат к форме).
