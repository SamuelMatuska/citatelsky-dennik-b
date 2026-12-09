<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

// Registrácia, prihlásenie a odhlásenie (e-mail + heslo, web guard so sessionou v cookie).
class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254', 'unique:pouzivatel,email'],
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ], [
            'email.required' => 'Zadajte e-mail.',
            'email.email' => 'E-mail nemá správny tvar.',
            'email.max' => 'E-mail môže mať najviac 254 znakov.',
            'email.unique' => 'Používateľ s týmto e-mailom už existuje.',
            'password.required' => 'Zadajte heslo.',
            'password.min' => 'Heslo musí mať aspoň 8 znakov.',
        ]);

        $user = User::create(['email' => $data['email'], 'heslo_hash' => $data['password']]);
        Auth::login($user);
        $request->session()->regenerate();

        return response()->json(['user' => $this->present($user)], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'string'], 'password' => ['required', 'string']]);

        if (! Auth::attempt(['email' => mb_strtolower(trim($data['email'])), 'password' => $data['password']])) {
            throw ValidationException::withMessages(['email' => 'Nesprávny e-mail alebo heslo.']);
        }
        $request->session()->regenerate();

        return ['user' => $this->present($request->user())];
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    // Pre hosťa vráti user = null (aj na získanie XSRF cookie pred prihlásením).
    public function me(Request $request)
    {
        return ['user' => $request->user() ? $this->present($request->user()) : null];
    }

    private function present(User $user): array
    {
        return ['id' => $user->id_pouzivatel, 'email' => $user->email];
    }
}
