<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\PlayerProfile;
use App\Models\User;
use App\Services\ClientActivityLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            PlayerProfile::query()->create([
                'user_id' => $user->id,
                'display_name' => $user->name,
                'language' => 'en',
            ]);

            return $user;
        });

        $token = $user->createToken($data['device_name'] ?? 'godot-client')->plainTextToken;

        return $this->success([
            'user' => (new UserResource($user->load('playerProfile')))->resolve($request),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'User registered.', 201);
    }

    public function login(LoginRequest $request, ClientActivityLogger $activityLogger): JsonResponse
    {
        $data = $request->validated();
        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->error('Invalid credentials.', 422, [
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->is_blocked) {
            return $this->error('Your account is blocked.', 403);
        }

        $user->forceFill(['last_seen_at' => now()])->save();

        $token = $user->createToken($data['device_name'] ?? 'godot-client')->plainTextToken;

        $activityLogger->record(
            $request,
            '/api/v1/auth/login',
            200,
            ['device_name' => $data['device_name'] ?? 'godot-client'],
            $user,
        );

        return $this->success([
            'user' => (new UserResource($user->load('playerProfile')))->resolve($request),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return $this->success(null, 'Logged out.');
    }
}
