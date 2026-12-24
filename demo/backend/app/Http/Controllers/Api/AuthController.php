<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    /**
     * Registrasi pengguna baru.
     *
     * Password dikirim apa adanya: cast 'hashed' pada model User yang meng-hash.
     * Role TIDAK dibaca dari request; default 'user' diatur oleh database.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $roleName = $request->input('role', 'user');
        $roleId = Role::firstOrCreate(['name' => $roleName])->id;

        $user = new User([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
        ]);
        $user->forceFill(['role_id' => $roleId])->save();

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user->load('role'),
        ], 201);
    }

    /**
     * Login dan kembalikan token JWT.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        $token = auth('api')->attempt($credentials);

        if (! $token) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], 401);
        }

        return response()->json([
            'message' => 'Login successfully',
            'user' => auth('api')->user()?->load('role'),
            'token' => $token,
        ]);
    }

    /**
     * Profil pengguna yang sedang terautentikasi.
     */
    public function me(): JsonResponse
    {
        return response()->json([
            'user' => auth('api')->user()?->load('role'),
        ], 200);
    }

    /**
     * Logout: token yang dipakai masuk blacklist sehingga tidak bisa dipakai lagi.
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Successfully logged out']);
    }
}
