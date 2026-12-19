<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // نسخة تجريبية: أي باسورد يدخل طول ما DEMO_MODE=true
        $demo = filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN);

        if (! $user || (! $demo && ! Hash::check($data['password'], $user->password))) {
            throw ValidationException::withMessages(['email' => ['الإيميل أو الباسورد غلط.']]);
        }

        return [
            'token' => $user->createToken('staff')->plainTextToken,
            'user' => $user->only('id', 'name', 'email', 'role'),
        ];
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request)
    {
        return $request->user()->only('id', 'name', 'email', 'role');
    }
}
