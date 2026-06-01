<?php

$csv = static fn (?string $value): array => array_values(array_filter(array_map(
    static fn (string $item): string => trim($item),
    explode(',', (string) $value),
)));

return [
    'require_client_headers' => env('GAMES_API_REQUIRE_CLIENT_HEADERS', true),
    'require_signature' => env('GAMES_API_REQUIRE_SIGNATURE', false),
    'allowed_clients' => $csv(env('GAMES_API_ALLOWED_CLIENTS', 'godot')),
    'default_game' => env('GAMES_API_DEFAULT_GAME', 'dice-table'),
    'max_dice_count' => (int) env('GAMES_API_MAX_DICE_COUNT', 100),
    'max_dice_sides' => (int) env('GAMES_API_MAX_DICE_SIDES', 1000),
    'allowed_app_versions' => $csv(env('GAMES_API_ALLOWED_APP_VERSIONS')),
    'signature_secret' => env('GAMES_API_SIGNATURE_SECRET'),
    'signature_window_seconds' => 300,
];
