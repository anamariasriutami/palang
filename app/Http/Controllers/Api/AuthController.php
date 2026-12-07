<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(\App\Http\Requests\API\LoginRequest $request)
    {
        if (! Auth::attempt($request->validated())) {
            return response()->json(['message' => 'Email atau password salah!'], 401);
        }
        $user = User::where('email', $request->validated()['email'])->firstOrFail();

        return response()->json(['message' => 'Login berhasil!', 'token' => $user->createToken('auth_token')->plainTextToken, 'token_type' => 'Bearer']);
    }

    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            'message' => 'Logout berhasil!',
        ]);
    }

    public function me(Request $request)
    {
        return new \App\Http\Resources\UserResource($request->user());
    }
}
