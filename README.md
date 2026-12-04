# Admin Polls — система управления публичными опросами

Laravel 11 · PHP 8.2+ · MySQL 8. **Вариант 4** (№14 по списку): код короткой ссылки — 9 строчных согласных латиницы,
часовой пояс `Asia/Novosibirsk`, порог 4 с на вопрос, доп. функция **D — перемешивание вариантов**.

## Запуск (Laragon / Windows или любой сервер)

```bash
composer install
copy .env.example .env          # Linux/macOS: cp .env.example .env
php artisan key:generate
```
В `.env` задайте `DB_*` (по умолчанию БД `polls`, пользователь `root`, пустой пароль). Создайте две базы:

```bash
mysql -u root -e "CREATE DATABASE polls CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE polls_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate:fresh --seed
php artisan serve
```
Админ-панель: <http://127.0.0.1:8000/admin>.

| Роль | Логин | Пароль |
|---|---|---|
| Администратор | `admin` | `toor` |
| Аналитик | `analyst` | `an@lyst-2026` |

Сидер загружает категории и опросы из `media/` и создаёт демо-данные (`DemoSeeder`):
короткие ссылки `bcdfghjkl` (опубликованный опрос), `mnpqrstvw` (закрытый), `wxzbcdfgh` (черновик)
и демо API-токен `demo-token-for-postman-0123456789abcdef` (только для разработки — отзовите в продакшене).

## Тесты

```bash
php artisan test        # 40+ feature-тестов, отдельная БД polls_test (см. phpunit.xml)
```

## Postman

Файлы в папке `postman/`: импортируйте `AdminPolls.postman_collection.json` и `AdminPolls.postman_environment.json`,
выберите окружение, запустите коллекцию (Runner). 12 запросов с тестами: API (401/404/структура JSON), публичные ссылки
(404/403/200), админка (редирект гостя, форма входа).

## Нагрузочная проверка CSV-экспорта

```bash
php artisan polls:fake-responses 1 50000
```
Затем «Экспорт CSV» на странице ответов. Экспорт потоковый, порциями по 500 строк (`memory_limit = 128M`).

## Маршруты

Фиксированные: `GET/POST /admin/login`, `POST /admin/logout`, `GET/POST /{code}`,
`GET /admin/polls/{poll}/responses/export`, `GET /api/polls/{poll}/stats`. Остальные — `/admin/...` (см. `routes/web.php`).

## Структура

- `app/Services` — бизнес-логика (опросы, ссылки, прохождение, статистика, экспорт)
- `app/Http/Requests` — валидация (Form Request), `app/Policies` — права (admin / analyst)
- `app/Observers/AuditObserver.php` — централизованный журнал действий
- `database/migrations` — единственный источник структуры БД; `db-dump.sql`, `ERD_scheme.png` — дамп и схема
- `DECISIONS.md` — архитектурные решения (требует собственных слов автора перед защитой)
