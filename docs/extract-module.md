# Extracting a module into its own application

> A module is the application boundary. Separate applications are a deployment
> decision you earn later, when infrastructure forces it. (FR-3.5, NFR-3.2)

Extracting `admin` out of the monolith changes **no domain code**. The module
code, `app/services/` and `app/models/` are reused as-is; only the *deployment
shell* around them is new: an entry script, a config tree, and a vhost.

---

## 1. When to extract

Extraction is a **deployment** decision, never an architectural preference.
Extract only when one of these is true:

| Trigger | Why it forces a separate application |
|---|---|
| Separate hostname | `admin.example.com` must not share cookies, sessions or logs with `example.com` |
| Separate scale | The admin panel needs its own PHP-FPM pool, memory limit or CPU quota |
| Restricted network | The admin panel must live behind a VPN / IP allow-list while the public site stays open |
| Separate release cadence | The admin panel must ship on its own schedule |
| Compliance boundary | Audit, data residency or a different operator for the admin plane |

**Not a trigger:** "the module has grown", "we might want to scale it later",
"the code feels separate". Keep it as a module until infrastructure forces the
split — a premature split duplicates the config tree, the boot sequence and the
deployment pipeline for no operational gain.

While it stays a module, the session realm is already isolated: the admin
module owns `${APP_CODE}_admin_session` (and `${APP_CODE}_admin_identity`),
the public site owns `${APP_CODE}_session` (and `${APP_CODE}_identity`). The
two coexist in one browser without collision (FR-4).

---

## 2. Steps

### 2.1 Create the new application shell

```
apps/admin/
├── config/
│   ├── bootstrap.php      # copy of the monolith's, alias root adjusted (§3)
│   ├── web.php            # new base config for the admin app
│   ├── local.php          # new, gitignored (cookieValidationKey!)
│   ├── stub.local.php     # tracked template
│   └── modules/
│       └── admin.php      # copy of the monolith's fragment
├── public/
│   └── index.php          # new entry script (§2.2)
├── runtime/
├── storage/
└── composer.json          # new package, SAME autoload root
```

### 2.2 New entry script — same boot sequence, verbatim

`apps/admin/public/index.php` copies the monolith's `public/index.php` boot
sequence unchanged (FR-3.5, AC-3):

```
autoload → dotenv (.env, fallback stub.env) → YII_DEBUG/YII_ENV → Yii.php
         → config/bootstrap.php → config → run
```

```php
<?php

$root = dirname(__DIR__);          // apps/admin

require $root . '/vendor/autoload.php';

if (is_file($root . '/.env')) {
    (new Symfony\Component\Dotenv\Dotenv())->loadEnv($root . '/.env');
} elseif (is_file($root . '/stub.env')) {
    (new Symfony\Component\Dotenv\Dotenv())->load($root . '/stub.env');
}

defined('YII_DEBUG') or define(
    'YII_DEBUG',
    filter_var($_ENV['APP_DEBUG'] ?? '0', FILTER_VALIDATE_BOOL)
);
defined('YII_ENV') or define('YII_ENV', $_ENV['APP_ENV'] ?? 'prod');

require $root . '/vendor/yiisoft/yii2/Yii.php';
require $root . '/config/bootstrap.php';

$config = require $root . '/config/web.php';

(new yii\web\Application($config))->run();
```

Only two things differ from the monolith's entry script:

- `$root` points at the **new** application directory, and
- the autoloader must resolve `app\` to the **monolith's** `app/` directory (or
  to a shared package — see §5).

### 2.3 Reuse `config/bootstrap.php` — adjust the alias root

`config/bootstrap.php` is a side-effect script: it registers the path aliases
and normalizes the DSN. Copy it into the new app and change **one** line — the
alias root — so that `@app` still points at the monolith's code:

```php
$root = dirname(__DIR__);           // apps/admin  (the NEW app)

// --- Aliases ---------------------------------------------------------------
Yii::setAlias('@root', $root);
Yii::setAlias('@app', $root . '/app');          // ← point this at the shared code
Yii::setAlias('@webroot', $root . '/public');
Yii::setAlias('@src', $root . '/src');
Yii::setAlias('@storage', $root . '/storage');
Yii::setAlias('@tests', $root . '/tests');
```

Two supported ways to keep `@app` correct:

1. **Same repository (recommended for the first split).** Keep the module,
   `app/services/` and `app/models/` in the monolith repository and point the
   new app's PSR-4 autoload at it:

   ```json
   "autoload": {
       "psr-4": {
           "app\\": "../../app/"
       }
   }
   ```

2. **Shared Composer package.** Move the reusable code into a package (e.g.
   `anovsiradj/app-core`) that both applications require. The PSR-4 root
   `"app\\": "app/"` stays identical inside the package.

### 2.4 New config tree

`apps/admin/config/web.php` is a **new** base config, not a copy of the
monolith's. Keep it to what the admin application actually needs:

```php
$config = [
    'id' => 'admin',
    'name' => (string) ($_ENV['APP_NAME'] ?? 'Admin'),
    'basePath' => '@app',
    'vendorPath' => '@root/vendor',
    'aliases' => [
        '@npm' => '@vendor/npm-asset',
    ],
    'bootstrap' => ['log', 'admin'],
    'components' => [
        'request' => ['cookieValidationKey' => ''],   // ← from config/local.php
        'session' => ['name' => ($_ENV['APP_CODE'] ?? 'app') . '_admin_session'],
        'user' => [
            'identityClass' => app\models\User::class,
            'enableAutoLogin' => true,
            'identityCookie' => ['name' => ($_ENV['APP_CODE'] ?? 'app') . '_admin_identity'],
        ],
        'db' => [/* same DSN / credentials */],
        'authManager' => ['class' => yii\rbac\DbManager::class],
        'urlManager' => ['enablePrettyUrl' => true, 'showScriptName' => false],
    ],
    'modules' => [
        'admin' => ['class' => app\modules\admin\Module::class],
    ],
];
```

Merge order stays the same (FR-2.5):

```
base config → config/modules/*.php → config/local.php (if it exists)
```

The `admin` module fragment (`config/modules/admin.php`) is copied unchanged —
it derives the session and identity-cookie names from `APP_CODE`.

> The module's `bootstrap()` sets the admin session name *only* for requests
> that target `/admin/…`. In the extracted application the admin app serves
> `/admin/…` as its **own** root, so the URL prefix check still matches — the
> module needs no code change. If you serve the admin app under a different
> prefix, adjust `Module::handlesRequest()` accordingly.

### 2.5 New vhost

```nginx
server {
    listen 443 ssl http2;
    server_name admin.example.com;
    root /var/www/my-app/apps/admin/public;   # the NEW docroot
    index index.php;

    # Admin-only access (the usual reason to extract in the first place).
    allow 10.0.0.0/8;
    deny  all;

    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

### 2.6 Database, RBAC, migrations

The extracted application points at the **same database** as the monolith —
that is the whole point: `app\models\User` and the RBAC tables are shared.

```bash
# from the extracted app
php yii migrate --interactive=0     # no-op: schema already applied
php yii rbac/init                   # no-op: roles/permissions already seeded
```

Do **not** create a second admin-user store. `app\models\User` stays the single
identity table (FR-4.5).

---

## 3. Entry-script portability

The boot sequence is the contract between the entry script and
`config/bootstrap.php` (AC-3). Copy it **in the same order**, because each step
depends on the previous one:

| # | Step | Why the order matters |
|---|---|---|
| 1 | `vendor/autoload.php` | Everything else needs the autoloader |
| 2 | `symfony/dotenv` (`loadEnv('.env')`, fallback `load('stub.env')`) | `YII_DEBUG`/`YII_ENV` and the DSN come from the environment |
| 3 | `define YII_DEBUG / YII_ENV` | `Yii.php` defines them itself — only if they are **not** already defined |
| 4 | `vendor/yiisoft/yii2/Yii.php` | Provides the `Yii` class used by `config/bootstrap.php` |
| 5 | `config/bootstrap.php` | Needs `Yii::setAlias()` (step 4) and `$_ENV` (step 2) |
| 6 | `config/web.php` | Needs the aliases (step 5) and the normalized DSN (step 5) |
| 7 | `Application::run()` | Needs the full config (step 6) |

`config/bootstrap.php` must **not** repeat steps 1–4, and must not return
anything: it is a side-effect script, not a config file.

---

## 4. What does not change

| Thing | Why |
|---|---|
| `app/modules/admin/` | The module code is the application; only its shell moved |
| `app/services/` | Domain services are framework-agnostic plain PHP classes |
| `app/models/` | `app\models\User` and friends are shared with the monolith |
| RBAC routes and permissions | `admin/*` stays the permission namespace in both apps |
| `src/migrations/` | One schema, one migration history, one database |
| The public site's files | The monolith keeps serving `example.com` |

The module is not "copied" and then edited — it is *moved* (or shared). If you
find yourself changing `app/modules/admin/controllers/BaseController.php` during
the extraction, the boundary is wrong.

---

## 5. What must be duplicated

| Thing | Why | Where |
|---|---|---|
| Entry script | Each application has its own process | `apps/admin/public/index.php` |
| Config tree | Each application has its own components, modules and merge order | `apps/admin/config/` |
| `cookieValidationKey` | CSRF/cookie validation keys must not be shared between applications | `apps/admin/config/local.php` (gitignored) |
| `APP_CODE` | Session, identity-cookie and cache prefixes | `apps/admin/.env` |
| `stub.env` / `stub.local.php` | Tracked templates for the new app | `apps/admin/` |
| `runtime/` | Ephemeral state is per-application | `apps/admin/runtime/` |
| `storage/` | Uploads/backups of the admin app | `apps/admin/storage/` |
| Vhost + deploy pipeline | Separate deployment unit | infrastructure |

**About `APP_CODE`:** it may stay the same **only if** the two applications are
never reachable under the same host name at the same time — otherwise the
session and identity cookies collide in the browser. Give the extracted
application its own `APP_CODE` (e.g. `myapp_admin`) unless you are certain the
hostnames differ.

**About `vendor/`:** share one `vendor/` directory when the applications live in
the same repository, or let each application install its own. Either way the
autoloader must resolve `app\` to the shared code directory (§2.3).

---

## 6. Worked example

### Before — one application, one module

```
my-app/
├── app/
│   ├── controllers/          # public site
│   ├── models/               # shared with admin
│   ├── modules/admin/        # ← the module to extract
│   ├── services/             # shared with admin
│   └── views/
├── config/
│   ├── bootstrap.php
│   ├── web.php               # mounts the `admin` module
│   ├── console.php
│   └── modules/admin.php
├── public/
│   └── index.php             # serves BOTH example.com and /admin
└── storage/
```

URLs: `example.com/` (public) and `example.com/admin/` (admin module).

### After — two applications, one shared codebase

```
my-app/
├── app/                      # ← SHARED code, still one copy
│   ├── models/
│   ├── modules/admin/
│   └── services/
├── config/                   # the monolith's config (public app)
├── public/
│   └── index.php
└── apps/
    └── admin/                # ← NEW application shell
        ├── config/
        │   ├── bootstrap.php # alias root adjusted → the shared app/
        │   ├── web.php
        │   ├── stub.local.php
        │   ├── local.php     # gitignored, own cookieValidationKey
        │   └── modules/
        │       └── admin.php
        ├── public/
        │   └── index.php     # same boot sequence
        ├── runtime/
        └── storage/
```

URLs: `example.com/` (public) and `admin.example.com/` (extracted admin).

### Request flow after the split

```
admin.example.com
  → apps/admin/public/index.php
    → autoload → dotenv → YII_DEBUG/YII_ENV → Yii.php
      → apps/admin/config/bootstrap.php   (aliases + DSN)
      → apps/admin/config/web.php
      → yii\web\Application::run()
        → app\modules\admin\Module::bootstrap()
          (sets ${APP_CODE}_admin_session before the session opens)
        → app\modules\admin/controllers/DefaultController
          → app\models\User  (the SAME table as the monolith)
```

The monolith keeps running unchanged:

```
example.com
  → public/index.php → … → app/controllers/SiteController
```

---

## 7. Checklist

- [ ] New application shell created (`apps/admin/`).
- [ ] Entry script copied with the **same** boot sequence, in the same order.
- [ ] `config/bootstrap.php` copied; `@app` pointed at the shared code.
- [ ] `config/web.php` written for the admin application (own `id`, own
      `cookieValidationKey` source, own `APP_CODE` prefix).
- [ ] `config/modules/admin.php` copied (derives names from `APP_CODE`).
- [ ] `config/local.php` created from `config/stub.local.php` — **own**
      `cookieValidationKey`.
- [ ] `.env` created — **own** `APP_CODE` (unless hostnames differ).
- [ ] Vhost added, docroot → `apps/admin/public/`, IP allow-list applied.
- [ ] `runtime/` and `storage/` writable by the web user.
- [ ] `php yii migrate --interactive=0` + `php yii rbac/init` run (idempotent).
- [ ] Admin login works in the new application; the monolith's admin URL is
      retired or redirects.
- [ ] No file under `app/` was modified during the split.
