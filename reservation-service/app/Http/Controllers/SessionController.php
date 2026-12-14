<?php

namespace App\Http\Controllers;

use App\Models\User;
use Cotton\Jwt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class SessionController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        $user = User::where('email', strtolower($credentials['email']))->first();
        abort_unless($user && Hash::check($credentials['password'], $user->password), 401, 'Email atau password salah');

        return response()->json([
            'access_token' => Jwt::user($user->id, $user->role),
            'token_type' => 'Bearer',
            'expires_in' => Jwt::TTL,
            'user' => $user->only(['id', 'name', 'email', 'role']),
        ])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request): JsonResponse
    {
        $user = User::find((int) $request->attributes->get('jwt')->sub);
        abort_if($user === null, 401, 'Akun sesi tidak tersedia');

        return response()->json($user->only(['id', 'name', 'email', 'role']))->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request): Response
    {
        Jwt::revoke($request->attributes->get('jwt'));

        return response()->noContent();
    }
}
