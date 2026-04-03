<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], [
            'email'    => 'correo',
            'password' => 'contraseña',
        ]);

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Credenciales inválidas.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route('auth.redirect');
    }

  public function destroy(Request $request)
{
    \Illuminate\Support\Facades\Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    session()->forget([
        'current_membership_id',
        'current_tenant_id',
        'current_tenant_name',
        'current_tenant_slug',
        'current_role_id',
        'current_role_slug',
        'current_role_name',
        'current_org_id',
    ]);

    return redirect()->route('landing');
}
}