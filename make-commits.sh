#!/usr/bin/env bash
# Создаёт историю git из 17 осмысленных коммитов (имя и почта заданы ниже).
# Запуск из корня проекта (Git Bash в Laragon):  bash make-commits.sh
set -e
git init -q -b main 2>/dev/null || git init -q
git config user.name "Nesterenko Egor"
git config user.email "egornesterenkolega@gmail.com"

c() { msg="$1"; shift; git add -A -- "$@"; git commit -q -m "$msg" || true; }

git add -A -- . ':!app' ':!database' ':!routes' ':!resources' ':!tests' ':!media' ':!postman' ':!public/js' ':!public/css' \
  ':!config/polls.php' ':!bootstrap/app.php' ':!phpunit.xml' ':!.env.example' ':!README.md' ':!DECISIONS.md' ':!AI_USAGE.md' \
  ':!db-dump.sql' ':!ERD_scheme.png' ':!docs' ':!make-commits.sh' ':!.gitignore'
git add .gitignore
git commit -q -m "Initial Laravel 11 skeleton"

c "Configure app: variant 4 settings, API routing, env example, MySQL test database" config/polls.php bootstrap/app.php .env.example phpunit.xml
c "Add seed data from media (categories and polls JSON)" media
c "Add migrations: users, categories, polls, questions, options" database/migrations/0001_01_01_000000_create_users_table.php database/migrations/2026_12_01_000001_create_categories_table.php database/migrations/2026_12_01_000002_create_polls_tables.php
c "Add migrations: short links, responses, audit log, API tokens" database/migrations
c "Add Eloquent models and support helpers (Tz, Percent, Plural)" app/Models app/Support/Tz.php app/Support/Percent.php app/Support/Plural.php
c "Add policies for admin and analyst roles, base controller" app/Policies app/Http/Controllers/Controller.php
c "Add centralized audit log observer and service provider wiring" app/Observers app/Providers
c "Add admin login with brute-force protection and logout" app/Http/Controllers/Admin/AuthController.php app/Http/Requests/Admin/LoginRequest.php resources/views/layouts resources/views/admin/auth public/css
c "Add category management" app/Http/Controllers/Admin/CategoryController.php app/Http/Requests/Admin/CategoryRequest.php resources/views/admin/categories
c "Add poll management: rules, edit guard, service, dynamic form" app/Support/PollRules.php app/Services/PollEditGuard.php app/Services/PollService.php app/Http/Requests/Admin/StorePollRequest.php app/Http/Requests/Admin/UpdatePollRequest.php app/Http/Requests/Admin/StatusRequest.php app/Http/Controllers/Admin/PollController.php resources/views/admin/polls public/js resources/views/partials
c "Add short links with unique code generator" app/Services/ShortCodeGenerator.php app/Services/ShortLinkService.php app/Http/Requests/Admin/ShortLinkRequest.php app/Http/Controllers/Admin/ShortLinkController.php resources/views/admin/links
c "Add public survey page, access gate and atomic submission" app/Services/SurveyState.php app/Services/SurveyGate.php app/Services/SurveySubmissionService.php app/Http/Middleware/ResolveSurvey.php app/Http/Requests/Public app/Http/Controllers/SurveyController.php resources/views/public
c "Add responses list, CSV export and fake-responses command" app/Support/ResponseFilters.php app/Services/ResponseExporter.php app/Http/Controllers/Admin/ResponseController.php app/Console resources/views/admin/responses
c "Add statistics service and page" app/Services/StatsService.php app/Http/Controllers/Admin/StatsController.php resources/views/admin/stats
c "Add audit page, API tokens and REST statistics API" app/Http/Controllers/Admin/AuditController.php app/Http/Controllers/Admin/TokenController.php app/Http/Controllers/Api app/Http/Requests/Admin/TokenRequest.php app/Http/Middleware/ApiTokenAuth.php resources/views/admin/audit resources/views/admin/tokens
c "Register routes and database seeders" routes database/seeders
c "Add feature tests" tests
c "Add Postman collection and environment" postman
c "Add README, DECISIONS, AI_USAGE, ERD and DB dump placeholder" README.md DECISIONS.md AI_USAGE.md ERD_scheme.png docs db-dump.sql make-commits.sh

git add -A && git commit -q -m "Final touches" 2>/dev/null || true
git log --oneline
