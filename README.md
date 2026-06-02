# Games Backend

Laravel backend for multiple games, starting with Dice Table. It provides a versioned HTTP API for Godot and a Filament admin panel for users, sessions, dice rolls, events, statistics, and API testing.

## Environments

- Local: developer machine, usually `http://127.0.0.1:8000`.
- Staging: production-like server for testing HMAC, HTTPS, and app versions.
- Production: public API server behind HTTPS.

## Base API URLs

Local from the same PC:

```text
http://127.0.0.1:8000/api/v1
```

Local from a physical Android phone:

```text
http://IP_LOCAL_DEL_PC:8000/api/v1
```

On a real Android device, `localhost` points to the phone itself, not to the PC. Use the PC LAN IP, for example `http://192.168.1.50:8000/api/v1`.

Production example:

```text
https://api.example.com/api/v1
```

## Install

Requirements:

- PHP 8.3+
- Composer
- PHP `zip` extension enabled for Filament dependencies
- MySQL or MariaDB

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure MySQL/MariaDB in `.env`, then run migrations manually:

```bash
php artisan migrate
```

Optional seed data:

```bash
php artisan db:seed
```

The seeder creates `admin@example.com` / `password`, the `dice-table` game, and the initial modes.

Filament is available at:

```text
/admin
```

The admin interface defaults to Spanish and has an English option in the topbar language selector. The selected language is stored for one year in the `games_backend_locale` cookie.

If you do not use the seeder, create a Filament user and mark it as admin:

```bash
php artisan make:filament-user
php artisan tinker
```

```php
App\Models\User::where('email', 'your-email@example.com')->update(['is_admin' => true]);
```

## Important Env Vars

```env
APP_NAME="Games Backend"
APP_LOCALE=es
APP_FALLBACK_LOCALE=en

GODOT_CLIENT_ORIGINS=*

GAMES_API_REQUIRE_CLIENT_HEADERS=true
GAMES_API_REQUIRE_SIGNATURE=false
GAMES_API_ALLOWED_CLIENTS=godot
GAMES_API_DEFAULT_GAME=dice-table
GAMES_API_MAX_DICE_COUNT=100
GAMES_API_MAX_DICE_SIDES=1000
GAMES_API_ALLOWED_APP_VERSIONS=
GAMES_API_SIGNATURE_SECRET=
```

`GAMES_API_REQUIRE_CLIENT_HEADERS=true` applies to the full `/api/v1` group, including register and login. Godot should send the client headers from the first request.

`GAMES_API_REQUIRE_SIGNATURE=false` by default. HMAC is prepared for staging/production, but disabled initially so Godot integration is easier.

## Required Headers

Send these headers on every `/api/v1` request:

```text
Accept: application/json
Content-Type: application/json
X-Game-Client: godot
X-Game-Id: dice-table
X-App-Version: 0.1.0
X-Request-Id: UUID per request
Authorization: Bearer TOKEN
```

`Authorization` is only required for protected endpoints.

## Optional HMAC

When `GAMES_API_REQUIRE_SIGNATURE=true`, also send:

```text
X-Request-Timestamp: UNIX_TIMESTAMP
X-Request-Signature: HEX_HMAC_SHA256
```

Signature payload:

```text
method + "\n" + path + "\n" + timestamp + "\n" + sha256(body)
```

Example path:

```text
/api/v1/dice/roll
```

Use the secret from `GAMES_API_SIGNATURE_SECRET`. Requests outside the 5 minute time window are rejected.

## Response Format

Success:

```json
{
  "success": true,
  "data": {},
  "message": null
}
```

Error:

```json
{
  "success": false,
  "data": null,
  "message": "Validation failed.",
  "errors": {}
}
```

Invalid client headers:

```json
{
  "success": false,
  "data": null,
  "message": "Invalid game client headers.",
  "errors": {
    "X-Game-Client": ["The X-Game-Client header is required."]
  }
}
```

## Godot Flow

1. Register or login.
2. Store the Bearer token centrally.
3. Call `/me`.
4. Call `/me/ping` periodically.
5. Fetch `/games`.
6. Fetch `/games/dice-table/modes`.
7. Create a session.
8. Join a session if needed.
9. Request a dice roll.
10. Animate dice in Godot using numeric `result` values.
11. Read `interpreted_results` for poker dice symbols.
12. Read stats endpoints when needed.

## Poker Dice Mapping

The backend returns numeric official results. Godot should animate from numbers and render poker symbols with this mapping:

```text
1 = 9
2 = 10
3 = J
4 = Q
5 = K
6 = A
```

Example poker response fields:

```json
{
  "result": [6, 5, 5, 3, 1],
  "interpreted_results": ["A", "K", "K", "J", "9"],
  "combination_name": "pair"
}
```

Godot must not send official results. Laravel always generates the official roll.

## Curl Header Helper

Replace `TOKEN` and `UUID` as needed:

```bash
-H "Accept: application/json" \
-H "Content-Type: application/json" \
-H "X-Game-Client: godot" \
-H "X-Game-Id: dice-table" \
-H "X-App-Version: 0.1.0" \
-H "X-Request-Id: 11111111-1111-4111-8111-111111111111"
```

## Curl Examples

Register:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 11111111-1111-4111-8111-111111111111" \
  -d "{\"name\":\"Player One\",\"email\":\"player@example.com\",\"password\":\"password123\",\"device_name\":\"godot\"}"
```

Login:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 22222222-2222-4222-8222-222222222222" \
  -d "{\"email\":\"player@example.com\",\"password\":\"password123\",\"device_name\":\"godot\"}"
```

Me:

```bash
curl http://127.0.0.1:8000/api/v1/me \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 33333333-3333-4333-8333-333333333333" \
  -H "Authorization: Bearer TOKEN"
```

Ping:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/me/ping \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 44444444-4444-4444-8444-444444444444" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"current_game_code\":\"dice-table\",\"current_session_uuid\":\"SESSION_UUID\"}"
```

Games:

```bash
curl http://127.0.0.1:8000/api/v1/games \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 55555555-5555-4555-8555-555555555555"
```

Game modes:

```bash
curl http://127.0.0.1:8000/api/v1/games/dice-table/modes \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 66666666-6666-4666-8666-666666666666"
```

Generic dice roll 10d20:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/dice/roll \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 77777777-7777-4777-8777-777777777777" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"dice_count\":10,\"sides\":20,\"dice_type\":\"standard\"}"
```

Generic dice roll 5d4:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/dice/roll \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 88888888-8888-4888-8888-888888888888" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"dice_count\":5,\"sides\":4,\"dice_type\":\"standard\"}"
```

Poker dice roll, 3 dice:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/dice/roll \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 99999999-9999-4999-8999-999999999999" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"dice_count\":3,\"sides\":6,\"dice_type\":\"poker\"}"
```

Create Dice Table session:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/sessions \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"game_code\":\"dice-table\",\"game_mode_code\":\"solo-test\"}"
```

Session dice roll:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/sessions/SESSION_UUID/dice/roll \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"dice_count\":5,\"sides\":6,\"dice_type\":\"poker\"}"
```

Dice Table session roll:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/dice-table/sessions/SESSION_UUID/roll \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: cccccccc-cccc-4ccc-8ccc-cccccccccccc" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"dice_count\":5,\"sides\":6,\"dice_type\":\"poker\"}"
```

Dice Table stats:

```bash
curl http://127.0.0.1:8000/api/v1/dice-table/me/stats \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: dddddddd-dddd-4ddd-8ddd-dddddddddddd" \
  -H "Authorization: Bearer TOKEN"
```

## API Endpoints

Auth:

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout`
- `GET /api/v1/me`
- `PUT /api/v1/me/profile`
- `POST /api/v1/me/ping`

Games:

- `GET /api/v1/games`
- `GET /api/v1/games/{game:code}`
- `GET /api/v1/games/{game:code}/modes`

Sessions:

- `POST /api/v1/sessions`
- `GET /api/v1/sessions/{uuid}`
- `POST /api/v1/sessions/{uuid}/join`
- `POST /api/v1/sessions/{uuid}/leave`
- `POST /api/v1/sessions/{uuid}/start`
- `POST /api/v1/sessions/{uuid}/finish`
- `POST /api/v1/sessions/{uuid}/dice/roll`

Dice:

- `POST /api/v1/dice/roll`

Dice Table:

- `POST /api/v1/dice-table/sessions/{uuid}/roll`
- `GET /api/v1/dice-table/sessions/{uuid}/rolls`
- `GET /api/v1/dice-table/me/stats`

## Security Notes

- Official dice results are generated by Laravel.
- Godot must not send official dice results.
- Godot only sends roll parameters and optional metadata.
- Bearer tokens should be stored in one central Godot API client/service.
- Use HTTPS in production.
- Client headers help detect invalid integrations, but they are not the main security layer.
- Real security comes from Sanctum auth, authorization, server validation, rate limits, blocked-user checks, and optional HMAC.

## Admin Tools

Filament admin includes:

- Dashboard metrics.
- Online/recent users table with filters.
- CRUD resources for users, profiles, games, modes, sessions, participants, events, and dice rolls.
- API Testing page at `/admin/api-testing`.
- General statistics with user, game, session, dice, and API test metrics.
- Game session statistics with game/mode/status filters.
- Dice statistics with game/type/sides/user filters.
- Dice Table statistics with poker-combination, user, and session filters.
- Games row actions for statistics, API testing, sessions, and dice rolls.
- Game Modes game selector and game filter.
- Topbar language selector with cookie persistence.

## API Testing Admin

Open `/admin/api-testing` from the Filament panel.

Use it to select a game, endpoint group, and endpoint, then review the generated headers/body before executing a real request against the Laravel API. Selecting an endpoint reloads a valid example body for that endpoint.

The page records the latest admin test calls in `api_test_logs` with `is_test=true`. Stored headers, request bodies, and responses are sanitized: authorization headers, passwords, tokens, and secrets are masked. This page helps validate endpoints quickly, but it does not replace Postman, automated tests, or real Godot integration.

If a protected endpoint is selected, paste or create a Bearer token from the same page first. Use the session UUID field for session-specific endpoints.

## For Godot Integration

Suggested config:

```gdscript
var api_base_urls = {
    "development": "http://127.0.0.1:8000/api/v1",
    "android_device": "http://192.168.1.50:8000/api/v1",
    "production": "https://api.example.com/api/v1",
}
```

Expected headers pseudocode:

```gdscript
var headers = [
    "Accept: application/json",
    "Content-Type: application/json",
    "X-Game-Client: godot",
    "X-Game-Id: dice-table",
    "X-App-Version: 0.1.0",
    "X-Request-Id: " + new_uuid(),
]

if token != "":
    headers.append("Authorization: Bearer " + token)
```

For poker dice, animate from `result` numbers and render symbols from `interpreted_results`.
