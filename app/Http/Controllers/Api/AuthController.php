<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * Login
     *
     * Menukar email dan password dengan JWT. Maksimal 5 percobaan per menit.
     */
    public function login(LoginRequest $request)
    {
        $token = auth('api')->attempt($request->validated());

        // Pesan sama untuk email tidak terdaftar maupun password salah
        if (! $token) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        return $this->tokenResponse($token);
    }

    /**
     * Profil user yang sedang login
     */
    public function me(Request $request)
    {
        return new UserResource($request->user());
    }

    /**
     * Perbarui token
     *
     * Kirim token lama (boleh yang sudah kedaluwarsa) di header Authorization.
     * Token lama langsung tidak berlaku lagi.
     */
    #[Response(
        401,
        'Token tidak ada, rusak, sudah di-blacklist, atau melewati batas refresh',
        type: 'array{message: string}',
    )]
    public function refresh()
    {
        return $this->tokenResponse(auth('api')->refresh());
    }

    /**
     * Logout
     *
     * Token yang dipakai langsung tidak berlaku lagi.
     */
    public function logout()
    {
        auth('api')->logout();

        return response()->noContent();
    }

    private function tokenResponse(string $token): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ]);
    }
}
