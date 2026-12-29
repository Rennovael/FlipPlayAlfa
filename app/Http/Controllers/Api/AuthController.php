<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        // Public registration always creates a regular user. Role assignment belongs
        // to trusted seed/admin paths, never to client input.
        $attributes = $request->validated();
        $attributes['role'] = 'user';
        $user = User::create($attributes);
        $token = Auth::guard('api')->login($user);

        return $this->tokenResponse($token, 201, 'Akun berhasil dibuat.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $token = Auth::guard('api')->attempt($request->validated());

        if (! is_string($token)) {
            return response()->json([
                'message' => 'Email atau password tidak valid.',
            ], 401);
        }

        return $this->tokenResponse($token, 200, 'Login berhasil.');
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user('api'));
    }

    public function logout(): JsonResponse
    {
        Auth::guard('api')->logout();

        return response()->json(['message' => 'Logout berhasil.']);
    }

    private function tokenResponse(string $token, int $status, string $message): JsonResponse
    {
        /** @var User $user */
        $user = Auth::guard('api')->user();

        return response()->json([
            'message' => $message,
            'data' => (new UserResource($user))->resolve(),
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
        ], $status);
    }
}
