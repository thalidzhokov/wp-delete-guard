# Thalidzhokov Content Deletion Policies

WordPress plugin: per post type deletion policies — logging, trash blocking, and permanent delete protection.

**Repository:** https://github.com/thalidzhokov/wp-delete-guard  
**Author:** Albert Thalidzhokov  
**Requires:** WordPress 6.0+, PHP 8.0+

[English](#english) · [Русский](#русский)

---

## English

A must-have for administrators and site owners with a large team of editors and authors.

### Features

- Modes per post type: **Off**, **Log only**, **Block permanent delete**, **Block trash**
- Optional `EMPTY_TRASH_DAYS` cron cleanup when permanent delete is blocked
- Audit log: allowed and denied attempts (trash, permanent delete, restore)
- Log **source** stores the actor’s role(s) (e.g. `editor`), or `cli` / `cron` / `rest` / `code`
- Administrators and network super admins bypass blocks; actions are still logged
- In wp-admin, a blocked trash/delete returns to the list with an error notice (not a blank `wp_die` screen)
- Settings: users with `manage_options` only (typically administrators)
- Multisite: settings and log table are per site
- UI: Settings → Thalidzhokov Content Deletion Policies (Settings + Log tabs)
- Languages: English by default. Other locales come from translate.wordpress.org

### Modes

| Mode | Trash | Permanent delete | Cron `EMPTY_TRASH_DAYS` |
|------|-------|------------------|-------------------------|
| Off | allowed, no log | allowed, no log | allowed, no log |
| Log only | allowed + log | allowed + log | allowed + log |
| Block permanent delete | allowed + log | denied* + log | optional + log |
| Block trash | denied* + log | denied* + log | denied* + log |

\* Administrators / super admins are allowed; the event is logged as allowed.

New post types default to **Off**.

**Menus:** `wp_navigation` is Site Editor / block-theme menus. Classic Appearance → Menus use `nav_menu_item`; if that row is Off, it follows the Navigation Menus mode. Log titles look like `Menu name › Item title`.

### Installation

1. Copy the plugin to `wp-content/plugins/thalidzhokov-content-deletion-policies`
2. Activate **Thalidzhokov Content Deletion Policies**
3. Open **Settings → Thalidzhokov Content Deletion Policies** and configure modes

Or clone:

```bash
git clone https://github.com/thalidzhokov/wp-delete-guard.git wp-content/plugins/thalidzhokov-content-deletion-policies
```

### Enforcement

Blocks run through WordPress filters (not UI-only):

- `pre_trash_post`
- `pre_delete_post`
- `pre_delete_attachment`

Allowed trash/delete are logged in those `pre_*` filters (before the post is removed). Restore is logged on `untrashed_post`. Denied attempts are logged when the block runs.

In the classic admin list/editor, a denied trash or permanent delete redirects back to the referring screen with a dismissible error notice instead of WordPress’s generic `wp_die` error page.

If cron cleanup is denied, `_wp_trash_meta_time` is refreshed so `wp_scheduled_delete` does not retry the same post every day.

### Log

Stored in `{prefix}delete_guard_log`. Fields: status, action, user, source (user role(s), or `rest` / `cli` / `cron` / `code`), post snapshot (id, type, title), datetime.

Logs are kept indefinitely. The Log tab has a button to delete entries older than 30 days.

### Tests

See [tests/README.md](tests/README.md).

```bash
php wp-content/plugins/thalidzhokov-content-deletion-policies/tests/run.php
```

### Release zip

Build a WordPress.org-ready archive (no `.git`, no `tests/`, no `bin/`):

```bash
php bin/build-zip.php
```

Output: `releases/thalidzhokov-content-deletion-policies-{version}.zip` (folder root inside the zip is `thalidzhokov-content-deletion-policies/`).

Upload that zip on https://wordpress.org/plugins/developers/add/

### Plugin Check

Scan distributable code (skip local build/test artifacts and the release zip):

```bash
wp plugin check thalidzhokov-content-deletion-policies --exclude-directories=bin,tests,releases --exclude-files=.gitignore,.distignore
```

### Nested repository

This directory is its own Git repository and also lives inside the site repository. The site repository stores the plugin files as normal files. The plugin `.git` stays.

The site `.gitignore` ignores this plugin's `.git/`, `.gitignore`, `.gitattributes`, `bin/`, `tests/`, and `releases/`.

The first time the plugin files are not yet in the site index, add them from the site repository root like this. `git add` of this directory while `.git` is in place stores one gitlink (mode 160000) and does not store the file contents.

```bash
mv wordpress/wp-content/plugins/thalidzhokov-content-deletion-policies/.git /tmp/delete-guard-dotgit
git add -- wordpress/wp-content/plugins/thalidzhokov-content-deletion-policies
mv /tmp/delete-guard-dotgit wordpress/wp-content/plugins/thalidzhokov-content-deletion-policies/.git
```

On Windows PowerShell, use `Move-Item` and `$env:TEMP\delete-guard-dotgit` instead of `mv` and `/tmp/delete-guard-dotgit`.

Later commits of files already in the site index keep `.git` in place.

### License

GPLv2 or later (WordPress plugin license). See `license.txt`.

---

## Русский

Must-have для администраторов и владельцев сайтов с большой командой редакторов и авторов.

### Возможности

- Режимы по типу поста: **Выключено**, **Только логирование**, **Запрет полного удаления**, **Запрет корзины**
- Опциональная очистка по `EMPTY_TRASH_DAYS` (cron), если запрещено полное удаление
- Лог: одобренные и отклонённые попытки (корзина, удаление навсегда, восстановление)
- В **источнике** лога — роль(и) пользователя (например `editor`), либо `cli` / `cron` / `rest` / `code`
- Администраторы и суперадмины сети обходят запреты; действия всё равно пишутся в лог
- В админке при блокировке — возврат к списку с error-notice (не отдельная страница `wp_die`)
- Настройки: только с правом `manage_options` (обычно администраторы)
- Multisite: настройки и таблица лога — на каждый сайт
- UI: Настройки → Thalidzhokov Content Deletion Policies (вкладки «Настройки» и «Лог»)
- Языки: английский по умолчанию. Остальные локали — с translate.wordpress.org

### Режимы

| Режим | Корзина | Полное удаление | Cron `EMPTY_TRASH_DAYS` |
|-------|---------|-----------------|-------------------------|
| Выключено | да, без лога | да, без лога | да, без лога |
| Только логирование | да + лог | да + лог | да + лог |
| Запрет полного удаления | да + лог | отказ* + лог | по флагу + лог |
| Запрет корзины | отказ* + лог | отказ* + лог | отказ* + лог |

\* Админы / суперадмины могут; в логе статус «одобрено».

Новые типы постов по умолчанию **выключены**.

**Меню:** `wp_navigation` — меню Site Editor / блочной темы. Классика (Внешний вид → Меню) — `nav_menu_item`; если для них режим Выключено, действует режим «Меню навигации». В логе: `Имя меню › Пункт`.

### Установка

1. Скопировать плагин в `wp-content/plugins/thalidzhokov-content-deletion-policies`
2. Активировать **Thalidzhokov Content Deletion Policies**
3. Открыть **Настройки → Thalidzhokov Content Deletion Policies** и задать режимы

Или клон:

```bash
git clone https://github.com/thalidzhokov/wp-delete-guard.git wp-content/plugins/thalidzhokov-content-deletion-policies
```

### Как блокируется

Через фильтры ядра (не только скрытие кнопок):

- `pre_trash_post`
- `pre_delete_post`
- `pre_delete_attachment`

Одобренные trash/delete пишутся в этих `pre_*` (до удаления поста). Восстановление — на `untrashed_post`. Отказы — в момент блокировки.

В классической админке (список / редактор) при отказе — редирект обратно с dismissible error-notice, а не общая страница ошибки WordPress (`wp_die`).

Если cron-очистка запрещена, обновляется `_wp_trash_meta_time`, чтобы `wp_scheduled_delete` не долбил один и тот же пост каждый день.

### Лог

Таблица `{prefix}delete_guard_log`. Поля: статус, действие, пользователь, источник (роль(и) пользователя, либо `rest` / `cli` / `cron` / `code`), снимок поста (id, тип, title), дата/время.

Хранение бессрочное. На вкладке «Лог» — кнопка удаления записей старше 30 дней.

### Тесты

См. [tests/README.md](tests/README.md).

```bash
php wp-content/plugins/thalidzhokov-content-deletion-policies/tests/run.php
```

### Релизный zip

Сборка архива для wordpress.org (без `.git`, без `tests/`, без `bin/`):

```bash
php bin/build-zip.php
```

Результат: `releases/thalidzhokov-content-deletion-policies-{version}.zip` (внутри корень папки `thalidzhokov-content-deletion-policies/`).

Этот zip загружают на https://ru.wordpress.org/plugins/developers/add/

### Plugin Check

Проверка дистрибутивного кода (без локальных bin/tests и zip):

```bash
wp plugin check thalidzhokov-content-deletion-policies --exclude-directories=bin,tests,releases --exclude-files=.gitignore,.distignore
```

### Вложенный репозиторий

Эта папка — отдельный git-репозиторий и одновременно часть репозитория сайта. Репозиторий сайта хранит файлы плагина как обычные файлы. `.git` плагина остаётся.

В `.gitignore` сайта игнорируются `.git/`, `.gitignore`, `.gitattributes`, `bin/`, `tests/` и `releases/` этого плагина.

Первый раз, когда файлов ещё нет в индексе сайта, их добавляют из корня репозитория сайта так. `git add` этого каталога при лежащем на месте `.git` записывает одну ссылку (режим 160000) и не сохраняет содержимое файлов.

```bash
mv wordpress/wp-content/plugins/thalidzhokov-content-deletion-policies/.git /tmp/delete-guard-dotgit
git add -- wordpress/wp-content/plugins/thalidzhokov-content-deletion-policies
mv /tmp/delete-guard-dotgit wordpress/wp-content/plugins/thalidzhokov-content-deletion-policies/.git
```

В Windows PowerShell вместо `mv` и `/tmp/delete-guard-dotgit` — `Move-Item` и `$env:TEMP\delete-guard-dotgit`.

Следующие коммиты файлов, которые уже есть в индексе сайта, делают с `.git` на месте.

### Лицензия

GPLv2 или позднее (как у плагинов WordPress). См. `license.txt`.
