<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Verification is not required by the API, so new accounts are left unverified. */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $role = UserRole::from($data['role']);

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'shop_name' => $role === UserRole::Seller ? ($data['shop_name'] ?? null) : null,
        ]);
        $user->forceFill(['role' => $role, 'status' => UserStatus::Active])->save();

        return $this->tokenResponse($user, 'registration', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email'))->first();
        $password = (string) $request->input('password');

        // Always run one hash check so unknown emails take as long as wrong passwords.
        $valid = Hash::check($password, $user->password ?? $this->dummyHash());

        if (! $user || ! $valid) {
            throw ValidationException::withMessages(['email' => [__('auth.failed')]]);
        }

        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'email' => ['Administrators must sign in through the web admin panel.'],
            ]);
        }

        if (! $user->isActive()) {
            return response()->json([
                'message' => 'Your account has been suspended.',
                'error' => 'account_suspended',
            ], 403);
        }

        return $this->tokenResponse($user, $request->string('device_name')->toString());
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    private function tokenResponse(User $user, string $deviceName, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($deviceName)->plainTextToken,
            'user' => new UserResource($user),
        ], $status);
    }

    private function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('dummy-password-for-timing');
    }
}
