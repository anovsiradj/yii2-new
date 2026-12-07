# Admin module — browser E2E suite (Chrome DevTools)

Scope: the admin module's login → dashboard → logout flow, the realm isolation
(FR-4.1 / FR-4.5), the RBAC 403 (AC-10) and the asset isolation (NFR-2) —
executed in a **real browser** through the Chrome DevTools MCP
(`chrome-devtools-mcp`).

Codeception (`tests/functional/AdminSessionIsolationCest.php`) covers the
server-side invariants. This suite covers what only a browser shows:

- the layout the admin realm renders (its own navbar, its own assets),
- the **real** logout: a POST issued by `yii.js` (`data-method="post"`),
- the cookie names **on the wire** (`Set-Cookie` in the response headers),
- the redirect chain of every request.

## Preconditions

1. The app is served over HTTP. Any web server works; the suite was last run
   against `http://localhost:5085/phpmono/apps/yii2-new/public` (the app lives
   in a **sub-directory**, so the `baseUrl` handling is exercised — see
   E2E-A2).
2. `.env` exists and holds `DB_DSN`, `DB_USERNAME`, `DB_PASSWORD` and
   `YII_REQUEST_COOKIEVALIDATIONKEY`.
3. Fixtures:

   ```bash
   php tests/e2e/fixtures.php create   # admin + plain user, idempotent
   php tests/e2e/fixtures.php status   # show their ids and roles
   php tests/e2e/fixtures.php delete   # remove them again
   ```

   | Fixture | Credentials | Role |
   |---|---|---|
   | admin | `e2e-admin@example.test` / `e2e-admin-pw` | `admin` |
   | plain | `e2e-plain@example.test` / `e2e-plain-pw` | none |

4. **Cookie isolation**: every case runs in a fresh Chrome isolated context
   (`new_page {isolatedContext: "<case-id>"}`), so no case inherits a cookie
   from another one.

## Cases

| ID | Case | Expected |
|---|---|---|
| E2E-A1 | Guest opens `/admin` | 302 → `/admin/default/login`, admin layout (brand, `Home`, `Dashboard`) — no public `Login` link |
| E2E-A2 | Admin logs in | 302 → `/admin`; `myapp_admin_session` + `myapp_admin_identity` set, **no** `myapp_identity` |
| E2E-A3 | Admin dashboard | navbar: brand, `Home` → `/site/index`, Dashboard, `Logout (<user>)` → `/admin/default/logout` (`data-method="post"`) |
| E2E-A4 | Admin clicks Logout | POST `/admin/default/logout` → 302 → admin login; `myapp_admin_identity=deleted` |
| E2E-A5 | Admin session ⇒ public site | public navbar shows **Login** (guest) — no identity leak |
| E2E-A6 | Public login | `myapp_session` + `myapp_identity`; the admin realm stays authenticated |
| E2E-A7 | Admin logout (continues A6) | the public realm **stays** logged in (separate cookies) |
| E2E-A8 | Plain user opens `/admin` | **403** "You are not allowed to perform this action." |
| E2E-A9 | Admin assets | the admin page loads `yii.js` + bootstrap and **not** the public `site.css` |
| E2E-A10 | Admin dashboard → `Home` | the public welcome page (`/site/index`) with the public navbar; the public realm is still a **guest** and the admin session survives (`/admin` is still the dashboard) |

## How to run one case (Chrome DevTools MCP)

```
new_page             { url: "<base>/admin", isolatedContext: "<case-id>" }
navigate_page        { pageId, type: "url", url: "<base>/admin/default/login" }
take_snapshot        { pageId }                       → read the uids
fill_form            { pageId, elements: [{uid, value}, ...] }
click                { pageId, uid: "<submit button>" }
list_network_requests{ pageId, includePreservedRequests: true }
get_network_request  { pageId, reqid }                → status + Set-Cookie
evaluate_script      { pageId, function: "() => …" } → link attributes (data-method)
```

## Last run

- Date: 2026-12-07
- Base URL: `http://localhost:5085/phpmono/apps/yii2-new/public` (Apache; the app
  sits under a sub-directory → `baseUrl` = `/phpmono/apps/yii2-new/public`)
- Browser: Chrome 161.0.0.0 via `chrome-devtools-mcp`
- Result: **10/10 PASS**

| ID | Observed |
|---|---|
| E2E-A1 | `GET /admin` → 302 → `GET /admin/default/login` → 200; navbar: `Admin — My Application`, `Home`, `Dashboard` — no public `Login` link, i.e. the public layout is not used |
| E2E-A2 | `POST /admin/default/login` → 302 → `GET /admin` → 200; `set-cookie: myapp_admin_session=…; myapp_admin_identity=…; _csrf=…` — **no** `myapp_identity` |
| E2E-A3 | `link "Home" url="/phpmono/apps/yii2-new/public/site/index"` + `link "Logout (e2e_admin)" url="/phpmono/apps/yii2-new/public/admin/default/logout"` + `data-method="post"` (yii.js) |
| E2E-A4 | `POST /admin/default/logout` → 302 → `location: …/admin/default/login`; `set-cookie: myapp_admin_identity=deleted; myapp_admin_session=…` |
| E2E-A5 | admin page = Dashboard, public page (same browser context) navbar = `link "Login" url="…/public/site/login"` (guest) |
| E2E-A6 | `POST /site/login` → 302 → `set-cookie: myapp_session=…; myapp_identity=…`; reloading `/admin` still shows the Dashboard |
| E2E-A7 | after the admin logout (→ admin login page) the public page still shows `Logout (e2e_admin)` |
| E2E-A8 | `POST /admin/default/login` → 302, then `GET /admin` → **403** — heading `403`, text `You are not allowed to perform this action.` |
| E2E-A9 | admin page requests `bootstrap.css`, `bootstrap.bundle.js`, `jquery.js`, `yii.js` — **no** `site.css`; the public page requests `site.css` |
| E2E-A10 | click `Home` on the admin dashboard → `GET /site/index` → 200, public navbar (`My Application`, `Home`, `Admin`, `Login` — still a **guest**); clicking `Admin` again → the Dashboard is still there (the admin session cookie was not touched) |

### Observations (not failures)

- The 403 page of E2E-A8 is rendered by the application-level error action
  (`site/error`), so it uses the **public** layout (`site.css`, public navbar).
  The admin realm answers `403` as required (AC-10); the error view itself is
  not part of the admin module.
