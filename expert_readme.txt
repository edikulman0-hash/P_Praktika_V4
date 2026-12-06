================================================================================
РУКОВОДСТВО ЭКСПЕРТА / ПРОВЕРЯЮЩЕГО — ПЛАТФОРМА ECOCITY
================================================================================

1. ТРЕБОВАНИЯ К ОКРУЖЕНИЮ
--------------------------------------------------------------------------------
- PHP 8.2+ (рекомендуется PHP 8.4) с расширениями:
  pdo_mysql, gd, mbstring, openssl, fileinfo, curl, zip
- MySQL 8.0+ (с поддержкой CHECK-ограничений и генерируемых STORED-столбцов)
- Composer 2.x
- Локальный стек (например, OSPanel / Open Server Panel)

2. УСТАНОВКА И НАСТРОЙКА ПРОЕКТА
--------------------------------------------------------------------------------
1) Перейти в каталог приложения:
   cd ecocity

2) Установить зависимости PHP:
   composer install

3) Скопировать и настроить .env:
   cp .env.example .env
   php artisan key:generate

   Убедитесь, что в .env заданы параметры:
   APP_TIMEZONE=UTC
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ecocity
   DB_USERNAME=root
   DB_PASSWORD=

   TEST_DB_DATABASE=ecocity_test
   QUEUE_CONNECTION=database
   MAIL_MAILER=log

4) Подключить Git-хуки из корня репозитория:
   cd ..
   git config core.hooksPath .githooks

5) Создать базы данных `ecocity` и `ecocity_test` в MySQL 8.0, затем выполнить
   миграции и наполнение тестовыми данными:
   cd ecocity
   php artisan migrate:fresh --seed
   php artisan db:seed --class=LoadTestSeeder
   php artisan storage:link

3. ЗАПУСК ПЛАНИРОВЩИКА, ОЧЕРЕДИ И АВТОТЕСТОВ
--------------------------------------------------------------------------------
- Ручной запуск команды закрытия просроченных регистраций:
  php artisan events:close-registrations

- Запуск планировщика задач в фоновом/интерактивном режиме:
  php artisan schedule:work

- Запуск обработчика очереди писем/уведомлений:
  php artisan queue:work --tries=3

- Запуск полного набора автотестов:
  php artisan test

- Проверка стиля кода (Laravel Pint):
  ./vendor/bin/pint --test

4. УЧЁТНЫЕ ДАННЫЕ ДЕМОНСТРАЦИОННЫХ ПОЛЬЗОВАТЕЛЕЙ (ПРИЛОЖЕНИЕ А)
--------------------------------------------------------------------------------
Администраторы:
- admin@ecocity.wsk / adminpass
- admin2@ecocity.wsk / adminpass2

Обычные пользователи (user01..user30, пароль для всех: userpass1):
- user01@ecocity.wsk .. user30@ecocity.wsk / userpass1

Тестовые токены приглашений в команды:
- TESTINVITE00000000000000000000000000000000000000000000000000000001
- TESTINVITE00000000000000000000000000000000000000000000000000000002

5. ОСНОВНЫЕ МАРШРУТЫ И РОЛЕВАЯ МАТРИЦА ДОСТУПА
--------------------------------------------------------------------------------
Гость (guest):
- GET  /                    (home)              — главная страница
- GET  /about               (about)             — о проекте
- GET  /events              (events.index)      — каталог мероприятий
- GET  /events/{event}      (events.show)       — карточка мероприятия
- GET  /volunteer           (volunteer.show)    — форма заявки волонтёра
- POST /volunteer           (volunteer.store)   — отправка заявки волонтёра
- GET  /sitemap.xml         (sitemap)           — карта сайта
- GET  /register            (register)          — регистрация
- POST /register            (register.store)
- GET  /login               (login)             — вход
- POST /login               (login.store)
- GET  /invite/{token}      (invites.show)      — просмотр приглашения

Авторизованный пользователь (auth, роль user):
- POST /logout              (logout)
- GET/PUT /profile          (profile.show / profile.update)
- GET/PUT /profile/password (profile.password / profile.password.update)
- GET  /notifications       (notifications.index)
- POST /notifications/{id}/read, POST /notifications/read-all
- GET/POST/PUT /teams*, POST /teams/{team}/disband, /leave, /kick, /transfer-captain
- POST /teams/{team}/join-requests, POST /join-requests/{id}/approve|reject|withdraw
- POST /teams/{team}/invitations, POST /invitations/{id}/revoke, POST /invite/{token}/accept
- POST /events/{event}/registrations, POST /registrations/{id}/cancel

Дополнительно для администратора (роль admin):
- GET  /users, GET /users/export.csv, POST /users/{user}/block|unblock
- GET  /applications, POST /applications/{application}/approve|reject
- GET  /audit               (audit.index)
- GET  /reports, GET /reports/export, GET /reports/events/{event}.csv
- GET  /events/new, POST /events, GET /events/{event}/edit, PUT /events/{event},
  POST /events/{event}/status, DELETE /events/{event}
- POST /registrations/{id}/exclude
- POST /events/{event}/registrations/{registration}/attendance

6. ИЗВЕСТНЫЕ ОСОБЕННОСТИ И ОГРАНИЧЕНИЯ
--------------------------------------------------------------------------------
- При использовании драйвера очереди `database` письма и уведомления попадают
  в таблицу `jobs` и отправляются/логируются при запущенном `php artisan queue:work`.
- Условные уникальные индексы в MySQL 8.0 опираются на генерируемые STORED-столбцы;
  в тестовой среде используется отдельная БД `TEST_DB_DATABASE` с `RefreshDatabase`.
- Даты в БД хранятся в UTC, фильтрация по датам в админке/отчётах выполняется
  с учётом часового пояса `config('ecocity.display_timezone', 'Asia/Almaty')`.
================================================================================
