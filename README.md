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

## Dice Table Godot Integration Contract

Updated: 2026-06-09.

Summary of changes:

- Dice Table is now documented as the multi-game dice container.
- Dice Poker, Dice Score, Free Roll, Farkle, Liar's Dice, and Pig can share the same roll endpoint contract.
- New recommended roll fields are `game_mode_code`, `dice_profile_code`, `roll_context`, `turn_index`, `round_index`, and `is_free_roll`.
- Match summary submission and Dice Table stats/rankings endpoints are available for Godot end-of-match analytics.
- Polling-based private online rooms are available for two-player Dice Poker.
- Legacy roll payloads with `dice_count`, `sides`, and `dice_type` remain supported.
- Free Dice Roller profiles now include numeric D4/D6/D8/D10/D12/D20/D100, poker dice, and Fate/Fudge dice.

### Base URL

Use the versioned API base for API calls:

```text
http://127.0.0.1:8000/api/v1
```

On a physical Android device, replace `127.0.0.1` with the PC LAN IP.

### Backend Health

Health endpoint:

```text
GET /up
```

This endpoint is outside `/api/v1`, does not require a Bearer token, and is intended for a simple online/offline check. Godot should treat HTTP `200` as backend online. If the request times out, cannot connect, or returns a transport-level error, treat the backend as offline.

### Public Discovery Endpoints

These endpoints require the client headers when `GAMES_API_REQUIRE_CLIENT_HEADERS=true`, but do not require a Bearer token:

```text
GET /api/v1/games
GET /api/v1/games/dice-table
GET /api/v1/games/dice-table/modes
POST /api/v1/auth/register
POST /api/v1/auth/login
```

### Protected Gameplay, Match, And Stats Endpoints

These endpoints require `Authorization: Bearer TOKEN`:

```text
GET /api/v1/me
POST /api/v1/me/ping
POST /api/v1/sessions
GET /api/v1/sessions/{uuid}
POST /api/v1/sessions/{uuid}/join
POST /api/v1/sessions/{uuid}/leave
POST /api/v1/sessions/{uuid}/start
POST /api/v1/sessions/{uuid}/finish
POST /api/v1/sessions/{uuid}/dice/roll
POST /api/v1/dice/roll
POST /api/v1/dice-table/sessions/{uuid}/roll
GET /api/v1/dice-table/sessions/{uuid}/rolls
POST /api/v1/dice-table/matches/summary
GET /api/v1/dice-table/me/stats
GET /api/v1/dice-table/me/matches
GET /api/v1/dice-table/stats/global
GET /api/v1/dice-table/stats/dice-poker/hands
GET /api/v1/dice-table/rankings
```

Recommended roll endpoint for standalone/free Dice Table rolls:

```text
POST /api/v1/dice/roll
```

Recommended roll endpoint for an existing Dice Table session:

```text
POST /api/v1/dice-table/sessions/{uuid}/roll
```

Generic session roll endpoint:

```text
POST /api/v1/sessions/{uuid}/dice/roll
```

### Authentication And Guests

Godot must authenticate before calling roll/session/me endpoints. The backend currently does not expose anonymous protected API access. `dice_rolls.user_id` can be nullable at database level for legacy/internal cases, but the public roll endpoints are inside `auth:sanctum`.

For a guest-style player experience, Godot should create or reuse a lightweight account with `POST /api/v1/auth/register` or log in with `POST /api/v1/auth/login`, then store the returned Bearer token in one central API client.

Required headers for `/api/v1` requests when client headers are enabled:

```text
Accept: application/json
Content-Type: application/json
X-Game-Client: godot
X-Game-Id: dice-table
X-App-Version: 0.1.0
X-Request-Id: UUID per request
```

Add this header for protected endpoints:

```text
Authorization: Bearer TOKEN
```

Optional HMAC headers may also be required in staging/production if `GAMES_API_REQUIRE_SIGNATURE=true`:

```text
X-Request-Timestamp: UNIX_TIMESTAMP
X-Request-Signature: HEX_HMAC_SHA256
```

### Register Or Login

Register request:

```http
POST /api/v1/auth/register
Accept: application/json
Content-Type: application/json
X-Game-Client: godot
X-Game-Id: dice-table
X-App-Version: 0.1.0
X-Request-Id: 11111111-1111-4111-8111-111111111111
```

```json
{
  "name": "Guest 1234",
  "email": "guest-1234@example.com",
  "password": "password123",
  "device_name": "godot"
}
```

Successful auth response:

```json
{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "name": "Guest 1234",
      "email": "guest-1234@example.com"
    },
    "token": "1|plain-text-token",
    "token_type": "Bearer"
  },
  "message": "User registered."
}
```

### List Games And Modes

List games:

```http
GET /api/v1/games
Accept: application/json
X-Game-Client: godot
X-Game-Id: dice-table
X-App-Version: 0.1.0
X-Request-Id: 22222222-2222-4222-8222-222222222222
```

Example response:

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "code": "dice-table",
      "name": "Dice Table",
      "description": "Multi-game dice table.",
      "is_active": true,
      "metadata": null,
      "modes": [
        {
          "id": 1,
          "game_id": 1,
          "code": "dice_poker",
          "name": "Dice Poker",
          "description": "Poker-dice hand ranking mode.",
          "min_players": 1,
          "max_players": 4,
          "is_active": true,
          "settings": null
        }
      ]
    }
  ],
  "message": null
}
```

List Dice Table modes:

```text
GET /api/v1/games/dice-table/modes
```

### Create And Read Sessions

Create a Dice Table session:

```http
POST /api/v1/sessions
Accept: application/json
Content-Type: application/json
X-Game-Client: godot
X-Game-Id: dice-table
X-App-Version: 0.1.0
X-Request-Id: 33333333-3333-4333-8333-333333333333
Authorization: Bearer TOKEN
```

```json
{
  "game_code": "dice-table",
  "game_mode_code": "dice_poker",
  "settings": {
    "max_rolls": 3
  },
  "metadata": {
    "client": "godot"
  }
}
```

Session fields:

- `game_code` is required.
- `game_mode_code` is optional, but recommended for real game sessions. It must match an active mode for the selected game.
- `settings` is optional JSON.
- `metadata` is optional JSON.

Example session response:

```json
{
  "success": true,
  "data": {
    "id": 10,
    "uuid": "aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa",
    "game_id": 1,
    "game_mode_id": 1,
    "status": "waiting",
    "created_by_user_id": 1,
    "winner_user_id": null,
    "started_at": null,
    "finished_at": null,
    "last_activity_at": "2026-06-03T10:15:00.000000Z",
    "settings": {
      "max_rolls": 3
    },
    "result_summary": null,
    "metadata": {
      "client": "godot"
    }
  },
  "message": "Session created."
}
```

Read a session:

```text
GET /api/v1/sessions/{uuid}
```

### Legacy Roll Payload Still Supported

The backend still accepts the old dice payload:

```json
{
  "dice_count": 5,
  "sides": 6,
  "dice_type": "poker",
  "client_seed": "optional-client-seed"
}
```

Legacy notes:

- `sides` is still accepted.
- `dice_sides` is the new recommended name.
- `dice_type` may still be `standard` or `poker`; new Godot free-roll clients should use `numeric`, `poker`, or `fate`.
- If `dice_type = poker`, the backend forces 6 sides.
- If `dice_type = fate`, the backend uses 3 sides and returns symbolic `interpreted_results`.
- Godot must not send official dice results. Laravel always generates `result`.

### New Recommended Roll Payload

Recommended fields for Godot:

```json
{
  "game_mode_code": "dice_poker",
  "dice_type": "poker",
  "dice_profile_code": "poker_faces_a_k_q_j_10_9",
  "dice_count": 5,
  "dice_sides": 6,
  "roll_context": "turn_roll",
  "roll_index": 1,
  "turn_index": 1,
  "round_index": 1,
  "is_free_roll": false,
  "metadata": {
    "client_turn_id": "turn-1"
  }
}
```

Roll validation:

- All roll fields are optional for backward compatibility.
- Recommended required fields from Godot are `game_mode_code`, `dice_type`, `dice_profile_code`, `dice_count`, `dice_sides`, `roll_context`, and `is_free_roll`.
- `dice_count` must be an integer from 1 to `GAMES_API_MAX_DICE_COUNT`.
- `dice_sides` or `sides` must be an integer from 2 to `GAMES_API_MAX_DICE_SIDES`.
- `dice_type = poker` must use `dice_sides = 6`.
- `dice_type = fate` must use `dice_sides = 3`.
- `dice_type`, `game_mode_code`, `dice_profile_code`, and `roll_context` must be short safe strings.
- `roll_index`, `turn_index`, and `round_index` are optional integers from 0 to 65535.
- `metadata` must be a JSON object/array and must not be oversized.

### Recommended Code Values

`game_mode_code`:

| Code | Meaning | Notes |
|---|---|---|
| `dice_poker` | Dice Poker | Poker-dice hand ranking. |
| `dice_score` | Dice Score | Category scoring with poker dice. |
| `free_roll` | Free Roll | Free, sessionless, or sandbox roll. |
| `farkle` | Farkle / 10,000 | Future/metadata-ready mode. |
| `liar_dice` | Mentiroso / Dudo / Liar's Dice | Future/metadata-ready mode. |
| `pig` | Pig | Future/metadata-ready mode. |
| `shut_the_box` | Shut the Box | Catalog/future code. |
| `generala` | Generala | Catalog/future code. |
| `yacht` | Yacht-style | Catalog/future code. |
| `ship_captain_crew` | Ship, Captain and Crew | Catalog/future code. |
| `mia` | Mia / Mexico | Catalog/future code. |

Roll endpoints accept safe future `game_mode_code` values so data can be recorded. Session creation validates `game_mode_code` against active modes in the database.

`dice_type`:

| Code | Meaning |
|---|---|
| `numeric` | Numeric dice. Recommended for the Free Dice Roller. |
| `standard` | Legacy alias for numeric dice. |
| `poker` | Poker dice with faces 9, 10, J, Q, K, A. |
| `fate` | Fate/Fudge dice with symbolic faces `-`, `0`, `+`. |

`dice_profile_code`:

| Code | Meaning |
|---|---|
| `standard_d4` | Standard four-sided numeric die. |
| `standard_d6` | Standard six-sided numeric die. |
| `standard_d8` | Standard eight-sided numeric die. |
| `standard_d10` | Standard ten-sided numeric die. |
| `standard_d12` | Standard twelve-sided numeric die. |
| `standard_d20` | Standard twenty-sided numeric die. |
| `standard_d100` | Standard percentile numeric die. |
| `poker_faces_a_k_q_j_10_9` | 6-sided poker dice, numeric result maps to 9/10/J/Q/K/A symbols. |
| `fate_fudge_minus_blank_plus` | 3-sided Fate/Fudge dice, numeric result maps to `-`/`0`/`+` symbols. |

`roll_context`:

| Code | Meaning |
|---|---|
| `turn_roll` | Normal roll during a turn. |
| `session_roll` | Generic roll inside a session. |
| `free_roll` | Free/sandbox roll. |
| `risk_roll` | Push-your-luck or risk roll, for example Farkle. |
| `hidden_player_roll` | Hidden roll for bluffing games such as Liar's Dice. |

`is_free_roll`:

| Value | Meaning |
|---|---|
| `true` | Free/sandbox roll, not a structured match roll. |
| `false` | Roll belongs to a match/session/turn context. |

### Complete Roll Request Examples

All examples below use:

```http
POST /api/v1/dice/roll
Accept: application/json
Content-Type: application/json
X-Game-Client: godot
X-Game-Id: dice-table
X-App-Version: 0.1.0
X-Request-Id: UUID
Authorization: Bearer TOKEN
```

Use `POST /api/v1/dice-table/sessions/{uuid}/roll` with the same body when rolling inside an existing Dice Table session.

Dice Poker:

```json
{
  "game_mode_code": "dice_poker",
  "dice_type": "poker",
  "dice_profile_code": "poker_faces_a_k_q_j_10_9",
  "dice_count": 5,
  "dice_sides": 6,
  "roll_context": "turn_roll",
  "turn_index": 1,
  "round_index": 1,
  "is_free_roll": false
}
```

Dice Score:

```json
{
  "game_mode_code": "dice_score",
  "dice_type": "poker",
  "dice_profile_code": "poker_faces_a_k_q_j_10_9",
  "dice_count": 5,
  "dice_sides": 6,
  "roll_context": "turn_roll",
  "turn_index": 2,
  "round_index": 1,
  "is_free_roll": false,
  "metadata": {
    "category_code": "king"
  }
}
```

Free Roll D20:

```json
{
  "game_mode_code": "free_roll",
  "dice_type": "numeric",
  "dice_profile_code": "standard_d20",
  "dice_count": 3,
  "dice_sides": 20,
  "roll_context": "free_roll",
  "is_free_roll": true
}
```

Fate/Fudge Free Roll:

```json
{
  "game_mode_code": "free_roll",
  "dice_type": "fate",
  "dice_profile_code": "fate_fudge_minus_blank_plus",
  "dice_count": 4,
  "dice_sides": 3,
  "roll_context": "free_roll",
  "is_free_roll": true,
  "metadata": {
    "screen": "free_dice_roller"
  }
}
```

Farkle:

```json
{
  "game_mode_code": "farkle",
  "dice_type": "standard",
  "dice_profile_code": "standard_d6",
  "dice_count": 6,
  "dice_sides": 6,
  "roll_context": "risk_roll",
  "turn_index": 4,
  "round_index": 1,
  "is_free_roll": false,
  "metadata": {
    "turn_points": 350,
    "banked_points": 0
  }
}
```

Liar's Dice:

```json
{
  "game_mode_code": "liar_dice",
  "dice_type": "standard",
  "dice_profile_code": "standard_d6",
  "dice_count": 5,
  "dice_sides": 6,
  "roll_context": "hidden_player_roll",
  "turn_index": 1,
  "round_index": 3,
  "is_free_roll": false,
  "metadata": {
    "hidden": true,
    "player_slot": 1
  }
}
```

Pig:

```json
{
  "game_mode_code": "pig",
  "dice_type": "standard",
  "dice_profile_code": "standard_d6",
  "dice_count": 1,
  "dice_sides": 6,
  "roll_context": "turn_roll",
  "turn_index": 6,
  "round_index": 1,
  "is_free_roll": false,
  "metadata": {
    "turn_points": 18
  }
}
```

### Successful Roll Response

Poker roll response:

```json
{
  "success": true,
  "data": {
    "id": 123,
    "game_id": 1,
    "game_mode_code": "dice_poker",
    "game_session_id": null,
    "game_participant_id": null,
    "user_id": 1,
    "roll_uuid": "eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee",
    "dice_count": 5,
    "sides": 6,
    "dice_sides": 6,
    "dice_type": "poker",
    "dice_profile_code": "poker_faces_a_k_q_j_10_9",
    "roll_context": "turn_roll",
    "result": [6, 5, 5, 3, 1],
    "interpreted_results": ["A", "K", "K", "J", "9"],
    "normalized_result": "A,K,K,J,9",
    "total": null,
    "readable_summary": "pair",
    "combination_name": "pair",
    "roll_index": null,
    "turn_index": 1,
    "round_index": 1,
    "is_free_roll": false,
    "client_seed": null,
    "server_hash": "sha256-hash",
    "rolled_at": "2026-06-04T10:20:00.000000Z",
    "persisted": true,
    "metadata": {
      "client_metadata": null,
      "evaluation": {
        "normalized_result": "A,K,K,J,9",
        "combination_name": "pair"
      },
      "persisted": true,
      "standalone": true
    }
  },
  "message": "Dice rolled."
}
```

Numeric D20 free roll response:

```json
{
  "success": true,
  "data": {
    "id": 124,
    "game_id": 1,
    "game_mode_code": "free_roll",
    "game_session_id": null,
    "game_participant_id": null,
    "user_id": 1,
    "roll_uuid": "ffffffff-ffff-4fff-8fff-ffffffffffff",
    "dice_count": 3,
    "sides": 20,
    "dice_sides": 20,
    "dice_type": "numeric",
    "dice_profile_code": "standard_d20",
    "roll_context": "free_roll",
    "result": [18, 4, 12],
    "interpreted_results": ["18", "4", "12"],
    "normalized_result": "18,4,12",
    "total": 34,
    "readable_summary": "Total 34",
    "combination_name": null,
    "roll_index": null,
    "turn_index": null,
    "round_index": null,
    "is_free_roll": true,
    "client_seed": null,
    "server_hash": "sha256-hash",
    "rolled_at": "2026-06-04T10:25:00.000000Z",
    "persisted": true,
    "metadata": {
      "client_metadata": null,
      "evaluation": {
        "normalized_result": "18,4,12",
        "combination_name": null,
        "counts": {
          "18": 1,
          "4": 1,
          "12": 1
        },
        "total": 34,
        "readable_summary": "Total 34"
      },
      "persisted": true,
      "standalone": true
    }
  },
  "message": "Dice rolled."
}
```

Fate/Fudge free roll response:

```json
{
  "success": true,
  "data": {
    "id": 125,
    "game_id": 1,
    "game_mode_code": "free_roll",
    "game_session_id": null,
    "game_participant_id": null,
    "user_id": 1,
    "roll_uuid": "abababab-abab-4aba-8aba-abababababab",
    "dice_count": 4,
    "sides": 3,
    "dice_sides": 3,
    "dice_type": "fate",
    "dice_profile_code": "fate_fudge_minus_blank_plus",
    "roll_context": "free_roll",
    "result": [-1, 0, 1, 1],
    "interpreted_results": ["-", "0", "+", "+"],
    "normalized_result": "-,0,+,+",
    "total": 1,
    "readable_summary": "Fate total +1",
    "combination_name": null,
    "roll_index": null,
    "turn_index": null,
    "round_index": null,
    "is_free_roll": true,
    "client_seed": null,
    "server_hash": "sha256-hash",
    "rolled_at": "2026-06-04T10:26:00.000000Z",
    "persisted": true,
    "metadata": {
      "client_metadata": {
        "screen": "free_dice_roller"
      },
      "evaluation": {
        "normalized_result": "-,0,+,+",
        "combination_name": null,
        "counts": {
          "-1": 1,
          "0": 1,
          "1": 2
        },
        "total": 1,
        "readable_summary": "Fate total +1"
      },
      "persisted": true,
      "standalone": true
    }
  },
  "message": "Dice rolled."
}
```

### Match Summary And Stats

Godot can submit a Dice Table match summary after a local Dice Poker match ends:

```text
POST /api/v1/dice-table/matches/summary
```

This endpoint requires `Authorization: Bearer TOKEN` and the normal Godot client headers. The stored match summaries and aggregates are for analytics, profile stats, and player-facing rankings. They are not authoritative anti-cheat or competitive verification yet, because the summary is built client-side.

After this route is deployed and tested, Godot can enable:

```gdscript
StatsApiService.SUBMIT_MATCH_SUMMARY_ENABLED = true
```

Match summary request:

```json
{
  "game_code": "dice-table",
  "game_mode_code": "dice_poker",
  "backend_session_uuid": null,
  "play_mode": "vs_ai",
  "ai_difficulty": "normal",
  "started_at": "2026-06-05T10:00:00Z",
  "finished_at": "2026-06-05T10:05:00Z",
  "duration_seconds": 300,
  "player_count": 2,
  "winner_player_index": 1,
  "winner_display_name": "Joaquin",
  "best_hand": {
    "player_index": 1,
    "hand_code": "four_of_a_kind",
    "hand_label": "Four of a kind",
    "faces": ["K", "K", "K", "K", "9"],
    "rank": 7,
    "round": 1
  },
  "hand_counts": {
    "high_card": 2,
    "pair": 3,
    "two_pair": 1,
    "three_of_a_kind": 0,
    "straight": 0,
    "full_house": 1,
    "four_of_a_kind": 1,
    "five_of_a_kind": 0
  },
  "players": [
    {
      "player_index": 1,
      "display_name": "Joaquin",
      "auth_provider": "guest",
      "is_ai": false,
      "rounds_won": 1,
      "total_rolls": 6,
      "best_hand_code": "four_of_a_kind",
      "best_hand_faces": ["K", "K", "K", "K", "9"]
    },
    {
      "player_index": 2,
      "display_name": "Bot",
      "auth_provider": "ai",
      "is_ai": true,
      "ai_difficulty": "normal",
      "rounds_won": 0,
      "total_rolls": 5,
      "best_hand_code": "pair",
      "best_hand_faces": ["A", "A", "Q", "J", "9"]
    }
  ],
  "roll_source_summary": {
    "server": 7,
    "server_session": 4,
    "local_fallback": 1
  },
  "metadata": {
    "client": "godot",
    "app_version": "0.1.0"
  }
}
```

Successful match summary response:

```json
{
  "success": true,
  "data": {
    "id": 1,
    "uuid": "11111111-1111-4111-8111-111111111111",
    "game_code": "dice-table",
    "game_mode_code": "dice_poker",
    "created_at": "2026-06-05T10:05:05.000000Z",
    "stats_updated": true
  },
  "message": "Match summary saved."
}
```

Read endpoints:

```text
GET /api/v1/dice-table/me/stats
GET /api/v1/dice-table/me/matches?page=1&per_page=15&game_mode_code=dice_poker&play_mode=vs_ai
GET /api/v1/dice-table/stats/global
GET /api/v1/dice-table/stats/dice-poker/hands
GET /api/v1/dice-table/rankings?type=wins&limit=50
```

Ranking types:

```text
wins
best_hand
games_played
four_of_a_kind
five_of_a_kind
```

Stats response shape:

```json
{
  "success": true,
  "data": {
    "games_played": 10,
    "games_won": 6,
    "games_lost": 4,
    "games_drawn": 0,
    "vs_ai_games_played": 8,
    "vs_ai_games_won": 5,
    "local_games_played": 2,
    "online_games_played": 0,
    "total_rolls": 123,
    "server_rolls": 120,
    "local_fallback_rolls": 3,
    "best_dice_poker_hand": {
      "code": "four_of_a_kind",
      "rank": 7,
      "faces": ["K", "K", "K", "K", "9"],
      "at": "2026-06-05T10:05:00.000000Z"
    },
    "hand_counts": {
      "high_card": 0,
      "pair": 0,
      "two_pair": 0,
      "three_of_a_kind": 0,
      "straight": 0,
      "full_house": 0,
      "four_of_a_kind": 0,
      "five_of_a_kind": 0
    }
  },
  "message": null
}
```

Stats aggregation behavior:

- `games_played` increments for every saved summary from the authenticated user.
- The authenticated user is attached to player index `1` when that row is a non-AI player, otherwise to the first non-AI player.
- Wins count when `winner_player_index` matches that inferred current-player row. A winner on another row counts as a loss. A missing winner counts as a draw.
- `total_rolls` uses the current player's `total_rolls`, falling back to player index `1`.
- `server_rolls` adds `roll_source_summary.server` and `roll_source_summary.server_session`.
- `local_fallback_rolls` adds `roll_source_summary.local_fallback`.
- User hand counts use the current player's `hand_counts` when present, otherwise the top-level `hand_counts`.
- The user's best Dice Poker hand uses the current player's best hand when present, or the match `best_hand` when it belongs to the current player.

### Error Examples

No token on a protected endpoint:

```json
{
  "success": false,
  "data": null,
  "message": "Unauthenticated.",
  "errors": {}
}
```

Backend offline:

```json
{
  "godot_transport_error": true,
  "http_status": 0,
  "message": "Backend unavailable: connection failed, timed out, or /up did not return HTTP 200."
}
```

Payload invalid:

```json
{
  "success": false,
  "data": null,
  "message": "Validation failed.",
  "errors": {
    "sides": [
      "Poker dice must use 6 sides."
    ]
  }
}
```

Mode not supported when creating a session:

```json
{
  "success": false,
  "data": null,
  "message": "Validation failed.",
  "errors": {
    "game_mode_code": [
      "The selected game mode is invalid."
    ]
  }
}
```

### Compatibility Rules

The backend still accepts:

- `sides` instead of `dice_sides`.
- `dice_count` without explicit mode/profile/context.
- `dice_type = standard`.
- `dice_type = numeric`.
- `dice_type = poker`.
- `dice_type = fate`.
- `client_seed`.
- `metadata` as optional JSON.

Godot should now send:

- `game_mode_code` to identify the actual Dice Table minigame.
- `dice_type = numeric`, `poker`, or `fate`.
- `dice_profile_code` to identify the concrete die profile.
- `dice_sides` instead of `sides`.
- `roll_context` to explain why the roll happened.
- `is_free_roll` to separate sandbox/free rolls from match rolls.
- `turn_index` and `round_index` when the game has turns/rounds.
- Mode-specific `metadata` for stats that cannot be inferred from dice alone.
- Display `interpreted_results` for numeric, poker, and Fate/Fudge dice.
- Use `result` to calculate numeric and Fate/Fudge totals, or read the normalized `total` field.
- Do not treat Fate/Fudge dice as normal D3 values; their public display faces are `-`, `0`, and `+`.

### Important Game Rules

- Dice Table is the multi-game container, not a single poker-only game.
- Dice Poker and Dice Score are different modes.
- Dice Poker uses poker-dice hand ranking.
- Dice Score uses poker dice but scores categories.
- Poker dice do not have suits.
- There is no flush, straight flush, royal flush, or color in Dice Poker.
- `five_of_a_kind` means Repoker / five equal dice. It does not imply wildcards.
- Laravel generates official results. Godot must animate/render the returned `result`, not invent it client-side.
- Fate/Fudge dice store numeric values `-1`, `0`, and `1`, but Godot should render their symbolic `interpreted_results`.

### Poker Dice Mapping

For `dice_type = poker` and `dice_profile_code = poker_faces_a_k_q_j_10_9`:

| Numeric result | Poker face |
|---:|---|
| 1 | 9 |
| 2 | 10 |
| 3 | J |
| 4 | Q |
| 5 | K |
| 6 | A |

### Fate/Fudge Dice Mapping

For `dice_type = fate` and `dice_profile_code = fate_fudge_minus_blank_plus`:

| Numeric result | Display face |
|---:|---|
| -1 | `-` |
| 0 | `0` |
| 1 | `+` |

The roll total is the sum of the numeric `result` array.

Shared combination codes:

| Code | Meaning |
|---|---|
| `high_card` | High card |
| `pair` | Pair |
| `two_pair` | Two pair |
| `three_of_a_kind` | Three of a kind |
| `straight` | Straight |
| `full_house` | Full house |
| `four_of_a_kind` | Four of a kind |
| `five_of_a_kind` | Repoker / five of a kind |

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
10. Animate dice in Godot from the returned `result` values.
11. Display `interpreted_results` for numeric, poker, and Fate/Fudge dice.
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

For Fate/Fudge dice, render `interpreted_results` as `-`, `0`, and `+`; do not render the numeric values as D3 faces.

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

Free Dice Roller D20 x3:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/dice/roll \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 77777777-7777-4777-8777-777777777777" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"game_mode_code\":\"free_roll\",\"dice_type\":\"numeric\",\"dice_profile_code\":\"standard_d20\",\"dice_count\":3,\"dice_sides\":20,\"roll_context\":\"free_roll\",\"is_free_roll\":true}"
```

Free Dice Roller Fate/Fudge 4 dice:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/dice/roll \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 88888888-8888-4888-8888-888888888888" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"game_mode_code\":\"free_roll\",\"dice_type\":\"fate\",\"dice_profile_code\":\"fate_fudge_minus_blank_plus\",\"dice_count\":4,\"dice_sides\":3,\"roll_context\":\"free_roll\",\"is_free_roll\":true}"
```

Poker dice roll, 5 dice:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/dice/roll \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: 99999999-9999-4999-8999-999999999999" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"game_mode_code\":\"dice_poker\",\"dice_type\":\"poker\",\"dice_profile_code\":\"poker_faces_a_k_q_j_10_9\",\"dice_count\":5,\"dice_sides\":6,\"roll_context\":\"turn_roll\",\"is_free_roll\":false}"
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

Submit Dice Table match summary:

```bash
curl -X POST http://127.0.0.1:8000/api/v1/dice-table/matches/summary \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: dddddddd-dddd-4ddd-8ddd-dddddddddddd" \
  -H "Authorization: Bearer TOKEN" \
  -d "{\"game_code\":\"dice-table\",\"game_mode_code\":\"dice_poker\",\"play_mode\":\"vs_ai\",\"ai_difficulty\":\"normal\",\"started_at\":\"2026-06-05T10:00:00Z\",\"finished_at\":\"2026-06-05T10:05:00Z\",\"duration_seconds\":300,\"player_count\":2,\"winner_player_index\":1,\"winner_display_name\":\"Joaquin\",\"best_hand\":{\"player_index\":1,\"hand_code\":\"four_of_a_kind\",\"hand_label\":\"Four of a kind\",\"faces\":[\"K\",\"K\",\"K\",\"K\",\"9\"],\"rank\":7,\"round\":1},\"hand_counts\":{\"high_card\":2,\"pair\":3,\"two_pair\":1,\"three_of_a_kind\":0,\"straight\":0,\"full_house\":1,\"four_of_a_kind\":1,\"five_of_a_kind\":0},\"players\":[{\"player_index\":1,\"display_name\":\"Joaquin\",\"auth_provider\":\"guest\",\"is_ai\":false,\"rounds_won\":1,\"total_rolls\":6,\"best_hand_code\":\"four_of_a_kind\",\"best_hand_faces\":[\"K\",\"K\",\"K\",\"K\",\"9\"]},{\"player_index\":2,\"display_name\":\"Bot\",\"auth_provider\":\"ai\",\"is_ai\":true,\"ai_difficulty\":\"normal\",\"rounds_won\":0,\"total_rolls\":5,\"best_hand_code\":\"pair\",\"best_hand_faces\":[\"A\",\"A\",\"Q\",\"J\",\"9\"]}],\"roll_source_summary\":{\"server\":7,\"server_session\":4,\"local_fallback\":1},\"metadata\":{\"client\":\"godot\",\"app_version\":\"0.1.0\"}}"
```

Dice Table stats:

```bash
curl http://127.0.0.1:8000/api/v1/dice-table/me/stats \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee" \
  -H "Authorization: Bearer TOKEN"
```

Dice Table match history:

```bash
curl "http://127.0.0.1:8000/api/v1/dice-table/me/matches?per_page=15&game_mode_code=dice_poker" \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: ffffffff-ffff-4fff-8fff-ffffffffffff" \
  -H "Authorization: Bearer TOKEN"
```

Dice Table global stats:

```bash
curl http://127.0.0.1:8000/api/v1/dice-table/stats/global \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: abababab-abab-4aba-8aba-abababababab" \
  -H "Authorization: Bearer TOKEN"
```

Dice Poker hand stats:

```bash
curl http://127.0.0.1:8000/api/v1/dice-table/stats/dice-poker/hands \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: cdcdcdcd-cdcd-4cdc-8dcd-cdcdcdcdcdcd" \
  -H "Authorization: Bearer TOKEN"
```

Dice Table rankings:

```bash
curl "http://127.0.0.1:8000/api/v1/dice-table/rankings?type=wins&limit=50" \
  -H "Accept: application/json" \
  -H "X-Game-Client: godot" \
  -H "X-Game-Id: dice-table" \
  -H "X-App-Version: 0.1.0" \
  -H "X-Request-Id: efefefef-efef-4efe-8fef-efefefefefef" \
  -H "Authorization: Bearer TOKEN"
```

## Generic Game Rooms API

The room foundation is generic and game-mode driven. Dice Table is the first consumer, not the owner of the room architecture:

- `game_rooms` is the reusable lobby/container with a short join code.
- `game_room_participants` maps authenticated users to stable participant slots.
- `game_room_states` stores backend-owned, versioned JSON state for any game shape.
- `game_room_actions` is the generic accepted/rejected action audit log.
- A `game_sessions` row remains the shared match record used by existing rolls, events, and stats.
- A game-mode handler owns mode-specific validation and JSON state transitions.
- `dice-table` / `dice_poker` is the first registered online handler. Future Dice Table modes and non-dice games can add handlers without new room tables.
- `public_state` and `private_state` are separate storage fields so later hidden-information games do not have to expose private dice.
- The old `dice_table_rooms`, `dice_table_room_participants`, `dice_table_session_states`, and `dice_table_session_actions` tables are not dropped. The generic migration copies existing rows once, preserving the legacy tables for rollback/reference.

All routes below require Sanctum authentication, a non-blocked user, and the standard game client headers. HTTP polling is the current transport; WebSockets are intentionally deferred.

### Create A Private Room

```text
POST /api/v1/game-rooms
```

```json
{
  "game_code": "dice-table",
  "game_mode_code": "dice_poker",
  "visibility": "private",
  "player_count": 2,
  "rules": {
    "rounds": 1,
    "timer_seconds": 0,
    "ai_allowed": false
  },
  "metadata": {
    "client": "godot",
    "screen": "rooms"
  }
}
```

The backend creates the room, host slot `1`, linked `GameSession`, and waiting JSON state.

```json
{
  "success": true,
  "data": {
    "room_uuid": "ROOM_UUID",
    "room_code": "K7M9QP",
    "session_uuid": "SESSION_UUID",
    "state_uuid": "STATE_UUID",
    "player_slot": 1,
    "status": "waiting",
    "version": 1,
    "server_time": "2026-06-10T10:00:00.000000Z",
    "state": {}
  },
  "message": "Room created."
}
```

Room codes contain six uppercase characters and omit `0`, `O`, `1`, and `I`.

Compatibility alias: `POST /api/v1/dice-table/rooms`.

### Join A Room

```text
POST /api/v1/game-rooms/{room_code}/join
```

```json
{
  "display_name": "Guest Player",
  "metadata": {
    "client": "godot"
  }
}
```

When slot `2` joins a two-player Dice Poker room, both the room and linked game session become active. The response includes `player_slot: 2` and the active public state.

Compatibility alias: `POST /api/v1/dice-table/rooms/{room_code}/join`.

### Poll Session State

```text
GET /api/v1/game-rooms/{room_uuid}/state
```

Only active room participants may read it. The Dice Table alias accepts either the linked `GameSession` UUID or state UUID:

```text
GET /api/v1/dice-table/sessions/{session_uuid}/state
```

```json
{
  "success": true,
  "data": {
    "room_uuid": "ROOM_UUID",
    "room_code": "K7M9QP",
    "session_uuid": "SESSION_UUID",
    "state_uuid": "STATE_UUID",
    "status": "active",
    "version": 2,
    "server_time": "2026-06-09T10:00:00.000000Z",
    "state": {
      "game_mode_code": "dice_poker",
      "current_player_slot": 1,
      "round_index": 1,
      "turn_index": 1,
      "roll_index": 0,
      "dice": ["-", "-", "-", "-", "-"],
      "locked_indices": [],
      "allowed_actions": ["roll", "leave"]
    }
  },
  "message": null
}
```

Recommended Godot polling:

- Poll every 1 to 2 seconds while waiting for another player or another player's turn.
- Poll immediately after submitting an action.
- Render only when `version` changes.
- Treat the backend state as authoritative.
- Stop polling after `finished` or `cancelled`.
- Generate a new `metadata.client_action_id` UUID for each intended action and reuse it only when retrying that same request.

### Submit A Player Action

```text
POST /api/v1/game-rooms/{room_uuid}/actions
```

Roll:

```json
{
  "action": "roll",
  "player_slot": 1,
  "locked_indices": [0, 2],
  "expected_version": 4,
  "metadata": {
    "client_action_id": "CLIENT_ACTION_UUID"
  }
}
```

Lock without rolling:

```json
{
  "action": "lock_dice",
  "player_slot": 1,
  "locked_indices": [0, 2],
  "metadata": {
    "client_action_id": "CLIENT_ACTION_UUID"
  }
}
```

Stand and pass the turn:

```json
{
  "action": "stand",
  "player_slot": 1,
  "metadata": {
    "client_action_id": "CLIENT_ACTION_UUID"
  }
}
```

Supported Dice Poker actions are `roll`, `lock_dice`, `stand`, and `leave`. The previous `pass_turn` command remains accepted as a compatibility alias for `stand`.

The backend verifies the authenticated participant, player slot, current turn, roll limit, locked indices, allowed actions, and optional `expected_version`. Accepted actions increment the state version. A repeated accepted `client_action_id` returns the original result with `idempotent_replay: true` and does not roll again.

`client_action_id` may be top-level or at `metadata.client_action_id`. The compatibility alias is `POST /api/v1/dice-table/sessions/{session_uuid}/actions`.

### Leave A Session

```text
POST /api/v1/game-rooms/{room_uuid}/leave
```

```json
{
  "player_slot": 1,
  "metadata": {
    "client_action_id": "CLIENT_ACTION_UUID"
  }
}
```

Leaving marks the participant as left and cancels a waiting room or abandons an active room. The linked game session and turn state become cancelled.

Compatibility alias: `POST /api/v1/dice-table/sessions/{session_uuid}/leave`.

### Common Room Errors

- Room not found: HTTP `404`, `message: "Resource not found."`
- Room full or no longer joinable: HTTP `422`, with a `room` validation error.
- Online mode unavailable: HTTP `422`, `Online rooms are not available for this game mode yet.`
- Authenticated user is not a participant: HTTP `403`.
- Not your turn or player-slot spoofing: HTTP `422`, with a `player_slot` validation error.
- Duplicate accepted action: HTTP `200`, the original result, and `idempotent_replay: true`.
- Invalid payload: HTTP `422`, `message: "Validation failed."`, with field errors.

### Manual Online Smoke Check

Use the normal headers from the curl helper and two different Bearer tokens:

```bash
API_BASE="http://127.0.0.1:8000/api/v1"
HEADERS=(
  -H "Accept: application/json"
  -H "Content-Type: application/json"
  -H "X-Game-Client: godot"
  -H "X-Game-Id: dice-table"
  -H "X-App-Version: 0.1.0"
  -H "X-Request-Id: 11111111-1111-4111-8111-111111111111"
)

# 1. Token A creates a room.
curl -X POST "$API_BASE/game-rooms" "${HEADERS[@]}" \
  -H "Authorization: Bearer $TOKEN_A" \
  -d '{"game_code":"dice-table","game_mode_code":"dice_poker","visibility":"private","player_count":2,"rules":{"rounds":1}}'
# Expect: room_code, room_uuid, session_uuid, player_slot=1, status=waiting.
# State player 1 is connected and player 2 is disconnected.

# 2. Token B joins with the room_code from step 1.
curl -X POST "$API_BASE/game-rooms/ROOM_CODE/join" "${HEADERS[@]}" \
  -H "Authorization: Bearer $TOKEN_B" \
  -d '{"display_name":"Player 2"}'
# Expect: player_slot=2, status=active, player 2 connected,
# and allowed_actions contains roll for current_player_slot=1.

# 3. Token A polls by room UUID.
curl "$API_BASE/game-rooms/ROOM_UUID/state" "${HEADERS[@]}" \
  -H "Authorization: Bearer $TOKEN_A"
# Expect: status=active and current_player_slot=1.

# 4. Token B attempts to roll before its turn.
curl -X POST "$API_BASE/game-rooms/ROOM_UUID/actions" "${HEADERS[@]}" \
  -H "Authorization: Bearer $TOKEN_B" \
  -d '{"action":"roll","player_slot":2,"locked_indices":[],"metadata":{"client_action_id":"TOKEN_B_EARLY_ROLL_UUID"}}'
# Expect: HTTP 422, player_slot error, unchanged dice, rejected action log.

# 5. Token A rolls. Keep this client_action_id for step 8.
curl -X POST "$API_BASE/game-rooms/ROOM_UUID/actions" "${HEADERS[@]}" \
  -H "Authorization: Bearer $TOKEN_A" \
  -d '{"action":"roll","player_slot":1,"locked_indices":[],"metadata":{"client_action_id":"TOKEN_A_ROLL_UUID"}}'
# Expect: five dice, roll_index=1, incremented version, accepted action log.

# 6. Token A stands.
curl -X POST "$API_BASE/game-rooms/ROOM_UUID/actions" "${HEADERS[@]}" \
  -H "Authorization: Bearer $TOKEN_A" \
  -d '{"action":"stand","player_slot":1,"metadata":{"client_action_id":"TOKEN_A_STAND_UUID"}}'
# Expect: current_player_slot=2, dice reset, player 1 last_hand stored.

# 7. Token B rolls.
curl -X POST "$API_BASE/game-rooms/ROOM_UUID/actions" "${HEADERS[@]}" \
  -H "Authorization: Bearer $TOKEN_B" \
  -d '{"action":"roll","player_slot":2,"locked_indices":[],"metadata":{"client_action_id":"TOKEN_B_ROLL_UUID"}}'
# Expect: accepted action and roll_index=1.

# 8. Retry Token A's exact roll client_action_id.
curl -X POST "$API_BASE/game-rooms/ROOM_UUID/actions" "${HEADERS[@]}" \
  -H "Authorization: Bearer $TOKEN_A" \
  -d '{"action":"roll","player_slot":1,"locked_indices":[],"metadata":{"client_action_id":"TOKEN_A_ROLL_UUID"}}'
# Expect: idempotent_replay=true, original result, and no extra dice roll.
```

Current online limitations:

- Dice Poker private rooms support exactly two authenticated players.
- Transport is HTTP polling; WebSockets are not implemented.
- Public matchmaking, spectators, reconnect recovery, turn timers, AI room participants, chat, friends, Google login, and payments are not implemented.
- Dice Poker uses a maximum of three rolls by default. Player two receives the same roll count that player one used before standing.
- Other game modes return `Online rooms are not available for this game mode yet.` until a handler is registered.
- Filament provides read-only room, participant, state, and action debugging resources; it is not a matchmaking control panel.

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

Generic game rooms:

- `POST /api/v1/game-rooms`
- `POST /api/v1/game-rooms/{room_code}/join`
- `GET /api/v1/game-rooms/{room_uuid}/state`
- `POST /api/v1/game-rooms/{room_uuid}/actions`
- `POST /api/v1/game-rooms/{room_uuid}/leave`

Dice Table:

- `POST /api/v1/dice-table/rooms`
- `POST /api/v1/dice-table/rooms/{room_code}/join`
- `GET /api/v1/dice-table/sessions/{session_uuid}/state`
- `POST /api/v1/dice-table/sessions/{session_uuid}/actions`
- `POST /api/v1/dice-table/sessions/{session_uuid}/leave`
- `POST /api/v1/dice-table/sessions/{uuid}/roll`
- `GET /api/v1/dice-table/sessions/{uuid}/rolls`
- `POST /api/v1/dice-table/matches/summary`
- `GET /api/v1/dice-table/me/stats`
- `GET /api/v1/dice-table/me/matches`
- `GET /api/v1/dice-table/stats/global`
- `GET /api/v1/dice-table/stats/dice-poker/hands`
- `GET /api/v1/dice-table/rankings`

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
- Read-only resources for game rooms, room participants, room states, and room actions.
- Game room detail tabs for participants, state versions, and action history.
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

For numeric, poker, and Fate/Fudge dice, animate from `result` values and render display faces from `interpreted_results`.
