# nawasara/wifi

Public WiFi point monitoring for the Nawasara superapp framework. It is a hotspot registry with location coordinates and connection status, meant to be shown on a map alongside CCTV points (`nawasara/cctv`).

## Status v0.1.11

| Feature | Status |
|---|---|
| WiFi point registry plus CRUD | ready |
| Coordinates (latitude/longitude) per point | ready |
| Connection status (connected / disconnected), **manual** | ready |
| Quick status toggle from the table | ready |
| Automatic status probe (ping/HTTP) | not built yet |
| Map view (combined with CCTV) | not built yet, handled separately |
| Citizen SSO login (Google) | ready, pull spike (see below) |
| Login sessions page (who logged in, usage) | ready, read only |

Connection status in v0.1.0 is set **manually** through CRUD (an admin toggle). There is no automatic probe yet. That would need an IP/host column plus probe logic, which can be added later without a large migration (the `status` and `status_changed_at` structure is already in place for it).

## Setup

```bash
php artisan migrate
php artisan db:seed --class="Nawasara\\Wifi\\Database\\Seeders\\PermissionSeeder"
```

## Model

`WifiPoint` (`nawasara_wifi_points`):
- `name`, `location`: point identity
- `latitude`, `longitude`: coordinates, `decimal(10,7)`, nullable. Only points with complete coordinates are plotted on the map (the `mappable()` scope).
- `status`: `connected` or `disconnected`. Change it through `setStatus()` so `status_changed_at` is stamped consistently.
- `is_active`: admin enable/disable.

## Permissions

| Permission | For |
|---|---|
| `wifi.point.view` | View the WiFi point list |
| `wifi.point.create` | Add a point |
| `wifi.point.update` | Edit a point and toggle status |
| `wifi.point.delete` | Delete a point |
| `wifi.session.view` | View login sessions. Separate from `wifi.point.*` because rows hold a citizen's email and device |

## Citizen SSO login (spike, v0.1.9, fixed v0.1.10)

Hotspot login with a citizen account (Google, realm `ponorogo-citizen`), so
each session carries a name, an email and usage figures. This is a **spike**
to prove the flow end to end; it will move to RADIUS.

**Proven end to end on 14 Dec 2026** on the Kominfo test router: a phone
logged in with Google and was put online as `W-<MAC>` on profile
`sso-citizen`. Router-side material (config builder, API tool, hotspot pages)
and the router settings that silently break the flow are in
[`routeros/`](routeros/README.md).

```
phone → MikroTik login page → "Masuk dengan Google"
      → short trial login (internet open) → /nawasara-wifi/portal?router=&mac=&ip=
      → Keycloak → Google → /nawasara-wifi/portal/callback
      → session row (pending) + citizen profile (JIT, nawasara/citizen)
router scheduler, every 5 s: POST /nawasara-wifi/router/grants → RouterOS script
      → replaces the trial session with user W-<MAC> (status delivered)
      → runs the usage report at once, so the session turns active in seconds
router scheduler, every 60 s: POST /nawasara-wifi/router/usage → bytes + uptime (status active)
```

The result page says "Tersambung" only on `active`. `delivered` means the
router fetched the grant, not that the login on the router worked: on 14 Dec
the page showed "Tersambung" while the router had rejected the login.

The login step looks the device address up by MAC in the hotspot host table.
With `address-pool` on the hotspot server, `$(ip)` from the login page is the
translated address and `active login` fails with `unknown host IP`.

Decisions that look wrong but are not:

- **Trial first, then Google.** RouterOS 6 walled garden matches by IP.
  Google login and our Keycloak (behind Cloudflare) share IPs with millions
  of other services, so allowing them before login opens most of the
  internet, and it also fools Android's connectivity check so the login page
  never appears. Measured on the test router on 3 Dec 2026.
- **The router pulls.** Routers sit behind NAT; Nawasara cannot reach them.
- **The router executes the returned script** (`[:parse]`). Every value is
  checked against a strict pattern and a bad value rejects the script
  instead of being cleaned (`RouterScript`). RADIUS removes this.
- **Router token in the POST body**, not the query string, so it stays out
  of access logs.
- **No browsing history is recorded**: only duration and volume per session.

Credentials: Vault group `wifi-sso` (registered by this package):
`client_id`, `client_secret` (Keycloak client `wifi-portal`, confidential,
redirect `https://<app>/nawasara-wifi/portal/callback`) and `router_token`.
Keycloak base URL and realm come from `keycloak-warga`. Allowed routers are
listed in `nawasara-wifi.sso.routers`.

Table `nawasara_wifi_sso_sessions`: one row per login (router, mac, ip,
keycloak_sub, email, name, citizen_profile_id, bytes_in, bytes_out,
uptime_seconds, status).

### Login sessions page

`/nawasara-wifi/sessions` (menu WiFi Publik, Sesi Login) lists that table,
newest first, with filters for WiFi point and status and a search on email,
name or MAC. Decisions worth keeping:

- **Read only, no delete.** Rows are usage records the system writes, not
  data staff type in, so there is no typo to correct. Old rows go through a
  scheduled prune (Roadmap), not a button.
- **"Today" is a WIB day.** `app.timezone` is UTC; counting in UTC would put
  a 06.00 WIB login under yesterday.
- **Bytes use base 1024** (KB, MB, GB), matching what technicians see in
  Winbox, so the panel and the router agree.
- **Routers missing from config still show** under their raw key, so rows
  from a renamed or removed router stay visible and filterable.

## Roadmap

- **Auto-probe**: add an `ip_address`/`host` column plus a `wifi:probe` command (following the `cctv:probe` pattern) to update status automatically.
- **Citizen SSO on RADIUS**: replace the pull spike with FreeRADIUS (rlm_rest → Nawasara) and RADIUS accounting; add a retention prune for `nawasara_wifi_sso_sessions`.
- **Map view**: an interactive map page that plots WiFi and CCTV markers (`nawasara/cctv` also already has coordinates) on a single map.
