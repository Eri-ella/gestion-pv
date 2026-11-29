<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /** Connexion. */
    public function __invoke(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            Journal::enregistrer('auth.login_failed', $credentials['email'], 'Échec de connexion (identifiants incorrects).');

            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ]);
        }

        $request->session()->regenerate();

        if (! $request->user()->actif) {
            Journal::enregistrer('auth.login_refused', $credentials['email'], 'Connexion refusée : compte désactivé.');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Ce compte est désactivé.',
            ]);
        }

        Journal::enregistrer('auth.login', $request->user()->email, 'Connexion réussie.');

        return redirect()->intended(route('dashboard'));
    }

    /** Déconnexion → retour à la page de connexion. */
    public function destroy(Request $request)
    {
        Journal::enregistrer('auth.logout', $request->user()?->email, 'Déconnexion.');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
