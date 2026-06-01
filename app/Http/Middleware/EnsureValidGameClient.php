<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureValidGameClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $errors = [];

        if (config('games-api.require_client_headers')) {
            $errors = array_merge($errors, $this->validateClientHeaders($request));
        }

        if (config('games-api.require_signature')) {
            $errors = array_merge($errors, $this->validateSignature($request));
        }

        if ($errors !== []) {
            return response()->json([
                'success' => false,
                'data' => null,
                'message' => 'Invalid game client headers.',
                'errors' => $errors,
            ], 403);
        }

        return $next($request);
    }

    private function validateClientHeaders(Request $request): array
    {
        $errors = [];
        $client = $request->header('X-Game-Client');
        $gameId = $request->header('X-Game-Id');
        $appVersion = $request->header('X-App-Version');
        $requestId = $request->header('X-Request-Id');
        $allowedClients = config('games-api.allowed_clients', []);
        $allowedVersions = config('games-api.allowed_app_versions', []);

        if (! filled($client)) {
            $errors['X-Game-Client'][] = 'The X-Game-Client header is required.';
        } elseif ($allowedClients !== [] && ! in_array($client, $allowedClients, true)) {
            $errors['X-Game-Client'][] = 'The X-Game-Client header is not allowed.';
        }

        if (! filled($gameId)) {
            $errors['X-Game-Id'][] = 'The X-Game-Id header is required.';
        }

        if (! filled($appVersion)) {
            $errors['X-App-Version'][] = 'The X-App-Version header is required.';
        } elseif ($allowedVersions !== [] && ! in_array($appVersion, $allowedVersions, true)) {
            $errors['X-App-Version'][] = 'The X-App-Version header is not allowed.';
        }

        if (! filled($requestId)) {
            $errors['X-Request-Id'][] = 'The X-Request-Id header is required.';
        } elseif (! Str::isUuid($requestId)) {
            $errors['X-Request-Id'][] = 'The X-Request-Id header must be a valid UUID.';
        }

        return $errors;
    }

    private function validateSignature(Request $request): array
    {
        $errors = [];
        $timestamp = $request->header('X-Request-Timestamp');
        $signature = $request->header('X-Request-Signature');
        $secret = config('games-api.signature_secret');

        if (! filled($secret)) {
            $errors['X-Request-Signature'][] = 'A signature secret must be configured when signatures are required.';
        }

        if (! filled($timestamp)) {
            $errors['X-Request-Timestamp'][] = 'The X-Request-Timestamp header is required.';
        } elseif (! ctype_digit((string) $timestamp)) {
            $errors['X-Request-Timestamp'][] = 'The X-Request-Timestamp header must be a Unix timestamp.';
        } elseif (abs(now()->timestamp - (int) $timestamp) > (int) config('games-api.signature_window_seconds', 300)) {
            $errors['X-Request-Timestamp'][] = 'The X-Request-Timestamp header is outside the allowed time window.';
        }

        if (! filled($signature)) {
            $errors['X-Request-Signature'][] = 'The X-Request-Signature header is required.';
        }

        if ($errors !== []) {
            return $errors;
        }

        $bodyHash = hash('sha256', $request->getContent() ?: '');
        $payload = implode("\n", [
            strtoupper($request->method()),
            '/' . ltrim($request->path(), '/'),
            (string) $timestamp,
            $bodyHash,
        ]);
        $expected = hash_hmac('sha256', $payload, (string) $secret);

        if (! hash_equals($expected, (string) $signature)) {
            $errors['X-Request-Signature'][] = 'The X-Request-Signature header is invalid.';
        }

        return $errors;
    }
}
