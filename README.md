# My Application

Yii2 application template with a **modular-monolith** layout.

## What is this?

A Yii2 application template using a modular-monolith layout. It replaces both
`yii2-app-basic` and `yii2-app-advanced` with a single-application skeleton that
has a clear module boundary, a service layer, and a lifecycle-based folder tree.

> Modules are the application boundary. Separate applications are a deployment
> decision you earn later, when infrastructure forces it.

- PHP 8.5+ · Yii 2 (dev branch, `@dev`) · Bootstrap 5 · Codeception 5
- Single entry point, single `config/` tree, single deployment artefact
- Docroot at `public/` — nothing else is web-accessible
- No build step required to run

## Install

    composer create-project anovsiradj/yii2-new my-app

> **Not published on Packagist yet** — the command above fails with
> `package_not_found` until the package is released. Clone the repository
> instead:

    git clone git@github.com:anovsiradj/yii2-new.git my-app
    cd my-app
    composer install

Composer does the setup, through the scripts in `composer.json`:

- `post-root-package-install` (create-project) and `post-install-cmd` (every
  `composer install`) copy `stub.env` → `.env` — only if `.env` is absent,
- `post-create-project-cmd` sets the writable-directory permissions
  (`runtime`, `storage`, `public/assets` → `0777`, `yii` → `0755`) and appends
  a random `YII_REQUEST_COOKIEVALIDATIONKEY` to `.env`.

The key script only runs on `create-project`: in the clone flow, add
`YII_REQUEST_COOKIEVALIDATIONKEY` to `.env` yourself.

`.env` is **required**: the entry scripts load it directly and the app refuses
to start without it. There is no fallback to `stub.env`.

## First run

    # .env was created from stub.env by composer install
    # edit .env: APP_NAME, APP_CODE, APP_URL and the DB credentials
    php yii migrate
    php yii rbac/init
    php yii user/create-admin admin@example.test password
    php -S localhost:8080 -t public

- Public site: <http://localhost:8080/>
- Admin module: <http://localhost:8080/admin>

## Structure

    app/        runtime code — what runs per request
    src/        supporting material — ships with code, not executed per request
    storage/    durable data — uploads, backups
    tests/      verification
    config/     configuration
    public/     web docroot
    runtime/    ephemeral — cache, logs
    stub.env    env template; composer copies → .env

**The rule:** *`app/` runs; `src/` ships with the code but doesn't execute per
request; `storage/` survives; `runtime/` is disposable.*

| Path | One-line purpose |
|---|---|
| `app/services/` | Use cases. Call ActiveRecord, Query Builder, raw SQL — plain PHP classes, no repository interfaces |
| `app/models/` | ActiveRecord models (persistence + validation). Shared by the whole app, admin included |
| `app/modules/admin/` | Admin sub-application. Session-isolated. RBAC-protected |
| `app/controllers/` | Public-site controllers (thin: they delegate to services) |
| `app/views/` | Public-site views |
| `app/assets/` | Yii2 asset bundle classes |
| `app/commands/` | Console controllers (`rbac`, `user`, `backup`) |
| `src/migrations/` | Schema setup — path-loaded, not namespace-loaded |
| `src/assets/direct/` | Direct-use JS/CSS, published at runtime to `public/assets/<hash>/` |
| `src/assets/build/` | Build-tool sources (Vue/React/SCSS) — optional |
| `src/files/` | Static fixtures, templates, samples |
| `storage/uploads/`, `storage/backups/` | Durable runtime data (content gitignored) |
| `config/stub.local.php` | Tracked preset for `config/local.php` — copy it yourself (`cp config/stub.local.php config/local.php`) |
| `config/local.php` | Optional overrides, merged last when the file exists (gitignored) |

### `.gitignore` convention

Generated folders are ignored **per folder**, never with `.gitkeep` files:

| File | Content |
|---|---|
| `.gitignore` (root) | `/.env`, `/vendor/` |
| `runtime/.gitignore`, `public/assets/.gitignore`, `tests/_output/.gitignore`, `storage/uploads/.gitignore`, `storage/backups/.gitignore` | `*` + `!.gitignore` |
| `config/.gitignore` | `local.php` |

The folder itself stays in the repository (so it exists after a fresh clone);
only its content is ignored.

Folders that are intentionally empty — `app/modules/admin/models/`,
`src/assets/build/`, `src/files/`, `tests/_data/` — are **not** tracked: FR-9.4
forbids `.gitkeep`, and a `.gitignore` with `*` would hide the files the
developer adds later. Create them on demand; the paths above are where they
belong.

## Namespaces

All namespace segments are lowercase. Only class/file names are PascalCase.
PSR-4 root is exactly `{"app\\": "app/"}` — case in namespaces mirrors case in
folders, so there is no mental translation step.

    app\controllers\SiteController        → app/controllers/SiteController.php
    app\modules\admin\Module              → app/modules/admin/Module.php
    app\services\PostService              → app/services/PostService.php

## Boot sequence

The entry scripts own the boot order — `public/index.php` and `yii` are
self-documenting:

    autoload → dotenv (.env) → YII_DEBUG/YII_ENV → Yii.php
             → config/bootstrap.php → config → run

`config/bootstrap.php` only registers the path aliases and derives `@web` from
`APP_URL`. It does **not** load the autoloader, `.env`, the constants or
`Yii.php`.

## Console commands

| Command | Purpose |
|---|---|
| `php yii migrate` | Apply migrations from `src/migrations/` |
| `php yii rbac/init` | Seed roles (`admin`, `user`), permissions (`site/*`, `admin/*`), assign user #1 → `admin` |
| `php yii backup/create` | `mysqldump`/`pg_dump` → `storage/backups/backup-<timestamp>.sql`, keep last N |
| `php yii user/create-admin <email> <password>` | Create an admin user and assign the `admin` role |
| `php yii serve` | PHP built-in server with pretty URLs (dev) |

## Environment

Environment is loaded with `symfony/dotenv` from `.env` (copied from `stub.env`
by `composer install`; the file itself is gitignored). The file is **required** —
there is no fallback to `stub.env`. The environment constants use the Yii2
names — `YII_ENV` and `YII_DEBUG` — and `$_ENV` is the only source (there is no
`$_SERVER` fallback):

    YII_ENV    → YII_ENV        (dev, test, prod)
    YII_DEBUG  → YII_DEBUG      (0, 1)
    APP_URL    → @web base
    APP_CODE   → session/cookie/cache prefix
    APP_NAME   → Yii::$app->name

`DB_DSN` is used **verbatim** — there is no builder, so the DSN is whatever the
developer writes (`mysql:host=…;dbname=…`, `pgsql:host=…;dbname=…`). The
credentials are `DB_USERNAME` / `DB_PASSWORD`.

`YII_REQUEST_COOKIEVALIDATIONKEY` is the CSRF/cookie validation secret. The
composer script appends a random one to `.env` on `create-project`; in
production it must be set — an empty key is fatal.

`symfony/var-dumper` is a main dependency: `dump()` / `dd()` are available in
every environment, including `composer install --no-dev` production installs.

### PHP version support

| Target | Runtime (`composer install --no-dev`) | Dev toolchain (`composer install`) |
|---|---|---|
| PHP 8.5 | supported | supported |

The composer package requires `"php": ">=8.5"`, so PHP 8.4 and older are
outside the support matrix — Composer's platform check refuses to install and
to boot there. The pinned `yiisoft/yii2` dev branch already requires PHP ≥ 8.3;
the application raises the floor to 8.5 so the runtime and the dev toolchain
(PHPUnit 13) share one version.

## Add a module

The convention is `app/modules/<id>/Module.php` (namespace `app\modules\<id>`),
registered in `config/web.php`, optionally with a config fragment at
`config/modules/<id>.php`. With `<id>` = `api`:

1. `mkdir -p app/modules/api`
2. Create `app/modules/api/Module.php` (namespace `app\modules\api`), extending
   `yii\base\Module`. Implement `BootstrapInterface` if it needs URL rules or
   its own session name.
3. Register it in `config/web.php`.
4. Optional: add a config fragment at `config/modules/api.php` — both
   `config/web.php` and `config/console.php` merge every `config/modules/*.php`.

## Add a service

`app/services/OrderService.php` (namespace `app\services`). Plain PHP — extends
no Yii2 class; calls ActiveRecord / Query Builder / raw SQL directly; wired
through the DI container (`Yii::$app->get('orderService')` or
`Yii::createObject(...)`); called from thin controller actions.

`app/services/PostService.php` is the shipped example (FR-5.2): one read via
ActiveRecord, one write via ActiveRecord, one Query Builder aggregate, one raw
SQL query.

Deliberately excluded by design: repository interfaces, domain entities separate
from ActiveRecord, a `Domain/` folder, event sourcing, CQRS. Add them
individually if a project ever needs them — never by default.

## Admin module & session isolation

The `admin` module is the application-boundary example:

- `Module::bootstrap()` sets a **distinct session name**
  (`${APP_CODE}_admin_session`) *before the session opens* — admin and public
  sessions coexist in the same browser without collision (FR-4). The public
  realm uses `${APP_CODE}_session`.
- The auto-login cookies are separated the same way: `${APP_CODE}_identity`
  for the public site, `${APP_CODE}_admin_identity` for the admin realm, so an
  admin login never authenticates the public realm (and vice versa).
- If anything opens the session earlier, `BaseController::beforeAction()`
  re-applies the admin name as a fallback (FR-4.4).
- Every admin controller extends `BaseController`, which enforces
  `AccessControl` with the RBAC role `admin` — authenticated non-admins get 403.
- Admin identity uses the same `app\models\User` as the public site (FR-4.5).
  A **separate admin identity table** is an extension, not part of the template
  (out of scope per FR-4.5) — swap `user.identityClass` if a project needs it.

**Route-permission convention (FR-10.4):** route `admin/post/index` maps to
permission `admin/post/index`; the module-wide wildcard is `admin/*`.

## Uploads & backups

- `storage/` is **outside the docroot** and never symlinked into `public/`.
  Uploads are written by the `storage` component
  (`Yii::$app->storage->saveUpload($file, 'subdir')` → path relative to
  `@storage`) and served **only** through `app/controllers/FileController.php`
  (`actionDownload`), where authorization is the application's responsibility
  (a placeholder check + TODO marks the spot).
- Backups: `php yii backup/create` dumps MySQL/MariaDB (`mysqldump`) or
  PostgreSQL (`pg_dump`) into `storage/backups/backup-<timestamp>.sql` and keeps
  only the last `params['backup']['keep']` files (default 7; override in
  `config/local.php`). The DSN and the credentials come from the `db`
  component, so a `config/local.php` override is honoured — the dump always
  targets the database the application itself talks to. SQLite is not supported
  (tests-only backend).

## Frontend assets (optional)

Three tiers (FR-6):

| Tier | Location | Build step |
|---|---|---|
| Source (build) | `src/assets/build/` | Required (Vue/React/SCSS) |
| Source (direct) | `src/assets/direct/` | None — published to `public/assets/<hash>/` |
| Bundle class | `app/assets/*.php`, `app/modules/admin/assets/*.php` | None |

The template **must run without a build step**. To use Vite later (not shipped):

1. Add `package.json` with `vite`, configure `build.outDir` → `public/assets/build`.
2. Register the shipped `app/assets/BuildAsset.php` bundle — it already points
   at the compiled output with
   `basePath = '@webroot/assets/build'`, `baseUrl = '@web/assets/build'`.
3. Keep `public/assets/` gitignored — it is regenerated on deploy.

### Asset publishing

Publishing is disk-efficient by default: assets are published as **symlinks**,
so nothing is duplicated on disk and a source edit is visible immediately
(NFR-2).

| Setting | Default | Effect |
|---|---|---|
| `linkAssets` | `true` | publish as symlinks — no copy on disk |
| `forceCopy` | `false` | never re-copy (turned on automatically when `linkAssets` is off) |
| `appendTimestamp` | `true` | every asset URL gets `?v=<mtime>` (cache busting) |
| `dirMode` / `fileMode` | `0777` | the web-server user may always write |

Each flag can be overridden per deployment through the environment:

```env
YII_ASSETMANAGER_LINKASSETS=1
YII_ASSETMANAGER_FORCECOPY=0
YII_ASSETMANAGER_APPENDTIMESTAMP=1
```

Put them in `.env` (loaded by `symfony/dotenv`) — a shell export only reaches
them when PHP's `variables_order` contains `E` (`$_ENV` is otherwise empty).

Apache needs `Options FollowSymLinks` for symlinked assets — the shipped
`public/.htaccess` already contains it. Nginx follows symlinks by default.

## Test

    composer test          # vendor/bin/codecept run — unit + functional + acceptance

The suites need the same `.env` as the app (`composer install` creates it).

Acceptance tests need a real web server; they are skipped automatically when
none is listening. Start one to include them:

    php -S 127.0.0.1:8080 -t public

Functional tests verify the admin session isolation: admin login does not affect
the public session and vice versa.

A **browser** E2E suite for the admin module lives in `tests/e2e/`. It is driven
through the Chrome DevTools MCP — a real browser, so it covers what the HTTP
suites cannot: the admin layout, the real POST logout, the cookie names on the
wire and the redirect chain.

| File | Purpose |
|---|---|
| `tests/e2e/admin-browser.md` | The cases, the MCP calls and the recorded evidence of the last run |
| `tests/e2e/fixtures.php` | The fixtures: an admin user and a user without the `admin` role |

    php tests/e2e/fixtures.php create   # seed the fixtures (idempotent)
    php tests/e2e/fixtures.php status   # show their ids and roles
    php tests/e2e/fixtures.php delete   # remove them again

The test suites run against a disposable SQLite database (`runtime/test.db`)
that is rebuilt from the shipped migration on every run:

| File | Purpose |
|---|---|
| `tests/_bootstrap.php` | Boots the app in `YII_ENV=test` before the suites start |
| `config/test.php` | The test application config (module-yii2 entry) |
| `tests/unit.suite.yml`, `tests/functional.suite.yml`, `tests/acceptance.suite.yml` | Suite configuration |

## Deploy

1. `composer install --no-dev --optimize-autoloader`
2. **Edit the generated `.env`** — the install copies `stub.env`, so it carries
   the development defaults. Set the production values: `YII_ENV=prod`,
   `YII_DEBUG=0`, the DB DSN and a `YII_REQUEST_COOKIEVALIDATIONKEY`.
3. Ensure `runtime/`, `storage/`, `public/assets/` are writable by the web user.
4. Configure the web server docroot → `public/` (never the project root).
5. `php yii migrate --interactive=0` (up-only), then `php yii rbac/init` on
   first deploy.
6. Clear cache: `rm -rf runtime/cache/*`.

`composer.lock` is committed — the deployed dependency set is the locked one.
`yiisoft/yii2-gii` is a `require-dev` dependency and is enabled in
`config/web.php` only when `YII_ENV !== 'prod'`; a `--no-dev` production
install has no code generator.

Assets are published as symlinks (see [Asset publishing](#asset-publishing)),
so the app fails with HTTP 500 while `vendor/` is being rewritten — the
symlink target does not exist for a moment. Run `composer install` **before**
you point traffic at the new release; the published symlinks heal themselves
as soon as the vendor tree is back. `public/assets/` is regenerated on every
request and may be deleted at any time.

Nginx reference:

```nginx
server {
    listen 80;
    server_name example.test;
    root /var/www/my-app/public;      # docroot = public/, not the project root
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff2)$ {
        expires 30d;
        access_log off;
    }
}
```

Apache: a standard `.htaccess` ships in `public/`.

## License

MIT
