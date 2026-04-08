<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && (Auth::user()?->role ?? null) === 'admin') {
            return redirect()->route('admin.recipes.index');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'Неверный логин или пароль.',
            ]);
        }

        $request->session()->regenerate();

        if (($request->user()?->role ?? null) !== 'admin') {
            Auth::logout();
            throw ValidationException::withMessages([
                'email' => 'Доступ только для администратора.',
            ]);
        }

        return redirect()->route('admin.recipes.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
