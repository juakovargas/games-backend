<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\Request as HttpRequest;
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

    public string $gameId = 'dice-table';

    public string $appVersion = '0.1.0';

    public string $requestId = '';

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
        $this->loadSampleBody();
    }

    public function updatedSelectedEndpoint(): void
    {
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
        $this->selectedEndpoint = 'auth.login';
        $this->bodyJson = json_encode([
            'email' => $this->email,
            'password' => $this->password,
            'device_name' => 'filament-api-testing',
        ], JSON_PRETTY_PRINT);

        $this->sendRequest();

        $token = data_get($this->lastResult, 'json.data.token');
        if ($token) {
            $this->apiToken = $token;
            Session::put('admin_api_testing_token', $token);
        }
    }

    public function loadSampleBody(): void
    {
        $this->bodyJson = json_encode($this->sampleBody($this->selectedEndpoint), JSON_PRETTY_PRINT);
    }

    public function generateRequestId(): void
    {
        $this->requestId = (string) Str::uuid();
    }

    public function sendRequest(): void
    {
        $endpoint = $this->endpoints()[$this->selectedEndpoint] ?? null;

        if (! $endpoint) {
            return;
        }

        $this->generateRequestId();

        $method = $endpoint['method'];
        $path = $this->resolvePath($endpoint['path']);
        $body = in_array($method, ['GET', 'HEAD'], true) ? null : ($this->bodyJson ?: '{}');
        $headers = $this->headers((bool) ($endpoint['auth'] ?? false));
        $server = $this->serverHeaders($headers);
        $startedAt = microtime(true);

        try {
            $request = HttpRequest::create($path, $method, [], [], [], $server, $body);
            $response = app()->handle($request);
            $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);
            $content = $response->getContent();
            $decoded = json_decode($content, true);

            $this->lastResult = [
                'method' => $method,
                'url' => $path,
                'headers' => $this->maskedHeaders($headers),
                'body' => $body ? json_decode($body, true) : null,
                'status' => $response->getStatusCode(),
                'elapsed_ms' => $elapsedMs,
                'json' => json_last_error() === JSON_ERROR_NONE ? $decoded : null,
                'raw' => $content,
            ];
        } catch (\Throwable $exception) {
            $this->lastResult = [
                'method' => $method,
                'url' => $path,
                'headers' => $this->maskedHeaders($headers),
                'body' => $body ? json_decode($body, true) : null,
                'status' => 500,
                'elapsed_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'json' => null,
                'raw' => $exception->getMessage(),
            ];
        }
    }

    public function endpointGroups(): array
    {
        return collect($this->endpoints())
            ->groupBy('group')
            ->map(fn ($items) => $items->mapWithKeys(fn (array $endpoint, string $key): array => [
                $key => $endpoint['method'] . ' ' . $endpoint['path'],
            ])->all())
            ->mapWithKeys(fn (array $endpoints, string $group): array => [
                __("admin.api_testing.groups.{$group}") => $endpoints,
            ])
            ->all();
    }

    public function currentEndpoint(): array
    {
        return $this->endpoints()[$this->selectedEndpoint];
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
            'dice.generic' => ['group' => 'dice', 'method' => 'POST', 'path' => '/api/v1/dice/roll', 'auth' => true],
            'dice.session' => ['group' => 'dice', 'method' => 'POST', 'path' => '/api/v1/sessions/{uuid}/dice/roll', 'auth' => true],
            'dice_table.roll' => ['group' => 'dice_table', 'method' => 'POST', 'path' => '/api/v1/dice-table/sessions/{uuid}/roll', 'auth' => true],
            'dice_table.rolls' => ['group' => 'dice_table', 'method' => 'GET', 'path' => '/api/v1/dice-table/sessions/{uuid}/rolls', 'auth' => true],
            'dice_table.stats' => ['group' => 'dice_table', 'method' => 'GET', 'path' => '/api/v1/dice-table/me/stats', 'auth' => true],
        ];
    }

    private function sampleBody(string $endpoint): array
    {
        return match ($endpoint) {
            'auth.register' => [
                'name' => 'Player One',
                'email' => 'player@example.com',
                'password' => 'password123',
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
            'dice.generic' => [
                'dice_count' => 10,
                'sides' => 20,
                'dice_type' => 'standard',
                'client_seed' => 'filament',
            ],
            'dice.session' => [
                'dice_count' => 5,
                'sides' => 6,
                'dice_type' => 'standard',
            ],
            'dice_table.roll' => [
                'dice_count' => 5,
                'sides' => 6,
                'dice_type' => 'poker',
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
            'X-Game-Id' => $this->gameId,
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
            $headers['Authorization'] = 'Bearer ' . Str::mask($this->apiToken, '*', 8, max(strlen($this->apiToken) - 12, 0));
        }

        return $headers;
    }
}
