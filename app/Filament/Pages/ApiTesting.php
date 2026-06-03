<?php

namespace App\Filament\Pages;

use App\Models\ApiTestLog;
use App\Models\Game;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class ApiTesting extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static ?int $navigationSort = 70;

    protected string $view = 'filament.pages.api-testing';

    public string $apiToken = '';

    public string $email = '';

    public string $password = '';

    public string $gameClient = 'godot';

    public string $gameHeaderId = 'dice-table';

    public string $appVersion = '0.1.0';

    public string $requestId = '';

    public ?string $selectedGameId = null;

    public string $selectedGroup = 'auth';

    public string $selectedEndpoint = 'auth.login';

    public string $gameCode = 'dice-table';

    public string $sessionUuid = '';

    public string $bodyJson = '';

    public array $lastResult = [];

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.api_testing');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.api_testing.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.pages.api_testing.title');
    }

    public function mount(): void
    {
        $this->apiToken = (string) Session::get('admin_api_testing_token', '');
        $this->requestId = (string) Str::uuid();
        $this->email = 'player@example.com';
        $this->password = 'password123';

        $this->selectGameFromRequest();
        $this->selectEndpointFromRequest();
        $this->ensureEndpointSelection();
        $this->loadSampleBody();
    }

    public function updatedSelectedGameId(): void
    {
        $this->syncSelectedGame();
        $this->ensureEndpointSelection();
        $this->loadSampleBody();
    }

    public function updatedSelectedGroup(): void
    {
        $this->selectFirstEndpointForGroup();
        $this->loadSampleBody();
    }

    public function updatedSelectedEndpoint(): void
    {
        $this->ensureEndpointSelection();
        $this->loadSampleBody();
    }

    public function saveToken(): void
    {
        Session::put('admin_api_testing_token', $this->apiToken);

        Notification::make()
            ->title(__('admin.api_testing.token_saved'))
            ->success()
            ->send();
    }

    public function clearToken(): void
    {
        $this->apiToken = '';
        Session::forget('admin_api_testing_token');

        Notification::make()
            ->title(__('admin.api_testing.token_cleared'))
            ->success()
            ->send();
    }

    public function loginApi(): void
    {
        $this->selectedGroup = 'auth';
        $this->selectedEndpoint = 'auth.login';
        $this->bodyJson = json_encode([
            'email' => $this->email,
            'password' => $this->password,
            'device_name' => 'filament-api-testing',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $this->sendRequest();

        $token = data_get($this->lastResult, 'json.data.token');
        if ($token) {
            $this->apiToken = $token;
            Session::put('admin_api_testing_token', $token);
        }
    }

    public function loadSampleBody(): void
    {
        $this->bodyJson = json_encode(
            $this->sampleBody($this->selectedEndpoint),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        );
    }

    public function generateRequestId(): void
    {
        $this->requestId = (string) Str::uuid();
    }

    public function sendRequest(): void
    {
        $endpoint = $this->currentEndpoint();

        if ($endpoint === []) {
            $this->lastResult = [
                'status' => null,
                'elapsed_ms' => null,
                'raw' => __('admin.api_testing.no_endpoint_available'),
            ];

            return;
        }

        $this->generateRequestId();

        $method = $endpoint['method'];
        $path = $this->resolvePath($endpoint['path']);
        $requestBody = null;
        $body = null;

        if (! in_array($method, ['GET', 'HEAD'], true)) {
            $body = $this->bodyJson ?: '{}';
            $requestBody = json_decode($body, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->lastResult = [
                    'endpoint_key' => $this->selectedEndpoint,
                    'method' => $method,
                    'url' => $path,
                    'full_url' => url($path),
                    'headers' => $this->maskedHeaders($this->headers((bool) ($endpoint['auth'] ?? false))),
                    'body' => null,
                    'status' => null,
                    'elapsed_ms' => null,
                    'json' => null,
                    'raw' => json_last_error_msg(),
                    'success' => false,
                ];

                return;
            }
        }

        $headers = $this->headers((bool) ($endpoint['auth'] ?? false));
        $server = $this->serverHeaders($headers);
        $startedAt = microtime(true);

        try {
            $request = HttpRequest::create($path, $method, [], [], [], $server, $body);
            $response = app()->handle($request);
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
            $content = $response->getContent();
            $decoded = json_decode($content, true);
            $responseBody = json_last_error() === JSON_ERROR_NONE ? $decoded : ['raw' => $content];
            $status = $response->getStatusCode();

            $this->lastResult = [
                'endpoint_key' => $this->selectedEndpoint,
                'endpoint_label' => $this->endpointLabel($endpoint, $this->selectedEndpoint),
                'method' => $method,
                'url' => $path,
                'full_url' => url($path),
                'headers' => $this->maskedHeaders($headers),
                'body' => $requestBody,
                'status' => $status,
                'elapsed_ms' => $elapsedMs,
                'json' => json_last_error() === JSON_ERROR_NONE ? $decoded : null,
                'raw' => $content,
                'success' => $status >= 200 && $status < 300,
            ];

            $this->recordApiTestLog($endpoint, $path, $headers, $requestBody, $status, $responseBody, $elapsedMs);
        } catch (\Throwable $exception) {
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);

            $this->lastResult = [
                'endpoint_key' => $this->selectedEndpoint,
                'endpoint_label' => $this->endpointLabel($endpoint, $this->selectedEndpoint),
                'method' => $method,
                'url' => $path,
                'full_url' => url($path),
                'headers' => $this->maskedHeaders($headers),
                'body' => $requestBody,
                'status' => 500,
                'elapsed_ms' => $elapsedMs,
                'json' => null,
                'raw' => $exception->getMessage(),
                'success' => false,
            ];

            $this->recordApiTestLog(
                $endpoint,
                $path,
                $headers,
                $requestBody,
                500,
                ['message' => $exception->getMessage()],
                $elapsedMs,
            );
        }
    }

    public function clearTestLogs(): void
    {
        if (! $this->hasApiTestLogsTable()) {
            Notification::make()
                ->title(__('admin.api_testing.logs_unavailable'))
                ->warning()
                ->send();

            return;
        }

        ApiTestLog::query()->where('is_test', true)->delete();

        Notification::make()
            ->title(__('admin.api_testing.logs_cleared'))
            ->success()
            ->send();
    }

    public function gameOptions(): array
    {
        return Game::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn (string $name, int $id): array => [(string) $id => $name])
            ->all();
    }

    public function groupOptions(): array
    {
        return collect($this->availableEndpoints())
            ->pluck('group')
            ->unique()
            ->mapWithKeys(fn (string $group): array => [$group => __("admin.api_testing.groups.{$group}")])
            ->all();
    }

    public function endpointOptions(): array
    {
        return collect($this->availableEndpoints())
            ->filter(fn (array $endpoint): bool => $endpoint['group'] === $this->selectedGroup)
            ->mapWithKeys(fn (array $endpoint, string $key): array => [
                $key => $endpoint['method'] . ' ' . $this->endpointLabel($endpoint, $key),
            ])
            ->all();
    }

    public function currentEndpoint(): array
    {
        $endpoints = $this->availableEndpoints();

        if ($endpoints === []) {
            return [];
        }

        if (! array_key_exists($this->selectedEndpoint, $endpoints)) {
            $this->selectedEndpoint = array_key_first($endpoints);
        }

        $endpoint = $endpoints[$this->selectedEndpoint];
        $this->selectedGroup = $endpoint['group'];

        return $endpoint;
    }

    public function requestPreview(): array
    {
        $endpoint = $this->currentEndpoint();

        if ($endpoint === []) {
            return [];
        }

        $method = $endpoint['method'];
        $path = $this->resolvePath($endpoint['path']);
        $body = null;

        if (! in_array($method, ['GET', 'HEAD'], true)) {
            $body = json_decode($this->bodyJson ?: '{}', true);
            $body = json_last_error() === JSON_ERROR_NONE ? $body : ['_invalid_json' => json_last_error_msg()];
        }

        return [
            'method' => $method,
            'url' => url($path),
            'headers' => $this->maskedHeaders($this->headers((bool) ($endpoint['auth'] ?? false))),
            'body' => $body,
        ];
    }

    public function latestTestLogs(): Collection
    {
        if (! $this->hasApiTestLogsTable()) {
            return collect();
        }

        return ApiTestLog::query()
            ->with(['user:id,name,email', 'game:id,name,code'])
            ->latest('executed_at')
            ->limit(10)
            ->get();
    }

    public function baseUrl(): string
    {
        return url('/api/v1');
    }

    public function environmentName(): string
    {
        return (string) config('app.env');
    }

    public function selectedGameName(): string
    {
        if (filled($this->selectedGameId)) {
            $game = Game::query()->whereKey($this->selectedGameId)->first(['name', 'code']);

            if ($game) {
                return "{$game->name} ({$game->code})";
            }
        }

        return $this->gameCode;
    }

    public function responseJsonForDisplay(): string
    {
        if ($this->lastResult === []) {
            return '';
        }

        $payload = data_get($this->lastResult, 'json');

        if ($payload === null) {
            $payload = data_get($this->lastResult, 'raw');
        }

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: (string) $payload;
    }

    private function selectGameFromRequest(): void
    {
        $game = null;
        $gameId = request('game_id');
        $gameCode = request('game');

        if (filled($gameId)) {
            $game = Game::query()->whereKey($gameId)->first();
        }

        if (! $game && filled($gameCode)) {
            $game = Game::query()->where('code', $gameCode)->first();
        }

        $game ??= Game::query()
            ->where('code', config('games-api.default_game', 'dice-table'))
            ->first();

        $game ??= Game::query()->where('is_active', true)->orderBy('name')->first();

        if ($game) {
            $this->selectedGameId = (string) $game->id;
            $this->gameCode = $game->code;
            $this->gameHeaderId = $game->code;
        }
    }

    private function selectEndpointFromRequest(): void
    {
        $endpoint = request('endpoint');

        if (filled($endpoint)) {
            $this->selectedEndpoint = (string) $endpoint;
        }
    }

    private function syncSelectedGame(): void
    {
        $game = filled($this->selectedGameId)
            ? Game::query()->whereKey($this->selectedGameId)->first()
            : null;

        if (! $game) {
            $this->gameCode = (string) config('games-api.default_game', 'dice-table');
            $this->gameHeaderId = $this->gameCode;

            return;
        }

        $this->gameCode = $game->code;
        $this->gameHeaderId = $game->code;
    }

    private function ensureEndpointSelection(): void
    {
        $groups = $this->groupOptions();

        if ($groups === []) {
            return;
        }

        if (! array_key_exists($this->selectedGroup, $groups)) {
            $this->selectedGroup = array_key_first($groups);
        }

        $endpoints = $this->endpointOptions();

        if ($endpoints === []) {
            $this->selectFirstEndpointForGroup();

            return;
        }

        if (! array_key_exists($this->selectedEndpoint, $endpoints)) {
            $this->selectedEndpoint = array_key_first($endpoints);
        }
    }

    private function selectFirstEndpointForGroup(): void
    {
        $endpoints = $this->endpointOptions();

        if ($endpoints !== []) {
            $this->selectedEndpoint = array_key_first($endpoints);

            return;
        }

        $all = $this->availableEndpoints();

        if ($all !== []) {
            $this->selectedEndpoint = array_key_first($all);
            $this->selectedGroup = $all[$this->selectedEndpoint]['group'];
        }
    }

    private function availableEndpoints(): array
    {
        return collect($this->endpoints())
            ->filter(function (array $endpoint): bool {
                $gameCode = $endpoint['game_code'] ?? null;

                return $gameCode === null || $gameCode === $this->gameCode;
            })
            ->all();
    }

    private function endpoints(): array
    {
        return [
            'auth.register' => ['group' => 'auth', 'method' => 'POST', 'path' => '/api/v1/auth/register', 'auth' => false],
            'auth.login' => ['group' => 'auth', 'method' => 'POST', 'path' => '/api/v1/auth/login', 'auth' => false],
            'auth.logout' => ['group' => 'auth', 'method' => 'POST', 'path' => '/api/v1/auth/logout', 'auth' => true],
            'me.show' => ['group' => 'auth', 'method' => 'GET', 'path' => '/api/v1/me', 'auth' => true],
            'me.profile' => ['group' => 'auth', 'method' => 'PUT', 'path' => '/api/v1/me/profile', 'auth' => true],
            'me.ping' => ['group' => 'auth', 'method' => 'POST', 'path' => '/api/v1/me/ping', 'auth' => true],
            'games.index' => ['group' => 'games', 'method' => 'GET', 'path' => '/api/v1/games', 'auth' => false],
            'games.show' => ['group' => 'games', 'method' => 'GET', 'path' => '/api/v1/games/{gameCode}', 'auth' => false],
            'games.modes' => ['group' => 'games', 'method' => 'GET', 'path' => '/api/v1/games/{gameCode}/modes', 'auth' => false],
            'sessions.store' => ['group' => 'sessions', 'method' => 'POST', 'path' => '/api/v1/sessions', 'auth' => true],
            'sessions.show' => ['group' => 'sessions', 'method' => 'GET', 'path' => '/api/v1/sessions/{uuid}', 'auth' => true],
            'sessions.join' => ['group' => 'sessions', 'method' => 'POST', 'path' => '/api/v1/sessions/{uuid}/join', 'auth' => true],
            'sessions.leave' => ['group' => 'sessions', 'method' => 'POST', 'path' => '/api/v1/sessions/{uuid}/leave', 'auth' => true],
            'sessions.start' => ['group' => 'sessions', 'method' => 'POST', 'path' => '/api/v1/sessions/{uuid}/start', 'auth' => true],
            'sessions.finish' => ['group' => 'sessions', 'method' => 'POST', 'path' => '/api/v1/sessions/{uuid}/finish', 'auth' => true],
            'dice.generic_10d20' => ['group' => 'dice', 'method' => 'POST', 'path' => '/api/v1/dice/roll', 'auth' => true],
            'dice.generic_5d4' => ['group' => 'dice', 'method' => 'POST', 'path' => '/api/v1/dice/roll', 'auth' => true],
            'dice.poker' => ['group' => 'dice', 'method' => 'POST', 'path' => '/api/v1/dice/roll', 'auth' => true],
            'dice.session' => ['group' => 'dice', 'method' => 'POST', 'path' => '/api/v1/sessions/{uuid}/dice/roll', 'auth' => true],
            'dice_table.roll' => ['group' => 'dice_table', 'method' => 'POST', 'path' => '/api/v1/dice-table/sessions/{uuid}/roll', 'auth' => true, 'game_code' => 'dice-table'],
            'dice_table.rolls' => ['group' => 'dice_table', 'method' => 'GET', 'path' => '/api/v1/dice-table/sessions/{uuid}/rolls', 'auth' => true, 'game_code' => 'dice-table'],
            'dice_table.stats' => ['group' => 'dice_table', 'method' => 'GET', 'path' => '/api/v1/dice-table/me/stats', 'auth' => true, 'game_code' => 'dice-table'],
        ];
    }

    private function endpointLabel(array $endpoint, string $key): string
    {
        return __("admin.api_testing.endpoints.{$key}");
    }

    private function sampleBody(string $endpoint): array
    {
        return match ($endpoint) {
            'auth.register' => [
                'name' => 'Player One',
                'email' => 'player@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'device_name' => 'godot',
            ],
            'auth.login' => [
                'email' => $this->email,
                'password' => $this->password,
                'device_name' => 'godot',
            ],
            'me.profile' => [
                'display_name' => 'Player One',
                'language' => 'es',
            ],
            'me.ping' => [
                'current_game_code' => $this->gameCode,
                'current_session_uuid' => $this->sessionUuid ?: null,
            ],
            'sessions.store' => [
                'game_code' => $this->gameCode,
                'game_mode_code' => 'solo-test',
            ],
            'sessions.finish' => [
                'winner_user_id' => null,
                'result_summary' => [],
            ],
            'dice.generic_10d20' => [
                'game_mode_code' => 'free_roll',
                'dice_count' => 10,
                'dice_sides' => 20,
                'dice_type' => 'standard',
                'dice_profile_code' => 'standard_d20',
                'roll_context' => 'free_roll',
                'is_free_roll' => true,
                'client_seed' => 'filament',
            ],
            'dice.generic_5d4' => [
                'game_mode_code' => 'free_roll',
                'dice_count' => 5,
                'dice_sides' => 4,
                'dice_type' => 'standard',
                'dice_profile_code' => 'standard_d4',
                'roll_context' => 'free_roll',
                'is_free_roll' => true,
                'client_seed' => 'filament',
            ],
            'dice.poker', 'dice.session', 'dice_table.roll' => [
                'game_mode_code' => 'dice_poker',
                'dice_count' => 5,
                'dice_sides' => 6,
                'dice_type' => 'poker',
                'dice_profile_code' => 'poker_faces_a_k_q_j_10_9',
                'roll_context' => 'turn_roll',
                'is_free_roll' => false,
                'client_seed' => 'filament',
            ],
            default => [],
        };
    }

    private function resolvePath(string $path): string
    {
        return str_replace(
            ['{gameCode}', '{uuid}'],
            [$this->gameCode ?: config('games-api.default_game'), $this->sessionUuid ?: 'SESSION_UUID'],
            $path,
        );
    }

    private function headers(bool $withAuth): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Game-Client' => $this->gameClient,
            'X-Game-Id' => $this->gameHeaderId,
            'X-App-Version' => $this->appVersion,
            'X-Request-Id' => $this->requestId,
        ];

        if ($withAuth && filled($this->apiToken)) {
            $headers['Authorization'] = 'Bearer ' . $this->apiToken;
        }

        return $headers;
    }

    private function serverHeaders(array $headers): array
    {
        $server = [];

        foreach ($headers as $name => $value) {
            if ($name === 'Content-Type') {
                $server['CONTENT_TYPE'] = $value;
                continue;
            }

            $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
        }

        return $server;
    }

    private function maskedHeaders(array $headers): array
    {
        if (isset($headers['Authorization'])) {
            $headers['Authorization'] = 'Bearer ' . $this->maskToken($this->apiToken);
        }

        return $headers;
    }

    private function recordApiTestLog(
        array $endpoint,
        string $path,
        array $headers,
        ?array $requestBody,
        ?int $responseStatus,
        mixed $responseBody,
        ?int $durationMs,
    ): void {
        if (! $this->hasApiTestLogsTable()) {
            return;
        }

        ApiTestLog::query()->create([
            'user_id' => auth()->id(),
            'game_id' => filled($this->selectedGameId) ? (int) $this->selectedGameId : null,
            'endpoint_key' => $this->selectedEndpoint,
            'method' => $endpoint['method'],
            'url' => url($path),
            'request_headers' => $this->sanitizePayload($headers),
            'request_body' => $this->sanitizePayload($requestBody),
            'response_status' => $responseStatus,
            'response_body' => $this->sanitizePayload($responseBody),
            'duration_ms' => $durationMs,
            'is_test' => true,
            'executed_at' => now(),
        ]);

        $this->pruneTestLogs();
    }

    private function pruneTestLogs(): void
    {
        if (! $this->hasApiTestLogsTable()) {
            return;
        }

        $idsToDelete = ApiTestLog::query()
            ->where('is_test', true)
            ->latest('executed_at')
            ->skip(100)
            ->take(1000)
            ->pluck('id');

        if ($idsToDelete->isNotEmpty()) {
            ApiTestLog::query()->whereKey($idsToDelete)->delete();
        }
    }

    private function sanitizePayload(mixed $payload): mixed
    {
        if (! is_array($payload)) {
            return $payload;
        }

        $sanitized = [];

        foreach ($payload as $key => $value) {
            $normalizedKey = Str::lower((string) $key);

            if (Str::contains($normalizedKey, ['authorization', 'password', 'token', 'secret'])) {
                $sanitized[$key] = is_string($value) ? $this->maskToken($value) : '[filtered]';
                continue;
            }

            $sanitized[$key] = is_array($value) ? $this->sanitizePayload($value) : $value;
        }

        return $sanitized;
    }

    private function maskToken(string $token): string
    {
        if ($token === '') {
            return '[empty]';
        }

        if (strlen($token) <= 12) {
            return Str::mask($token, '*', 2);
        }

        return Str::mask($token, '*', 8, max(strlen($token) - 12, 0));
    }

    private function hasApiTestLogsTable(): bool
    {
        return Schema::hasTable('api_test_logs');
    }
}
