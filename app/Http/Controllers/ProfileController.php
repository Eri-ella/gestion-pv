<?php

namespace App\Http\Controllers;

use App\Support\Journal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profil.edit', ['user' => $request->user()->load(['role', 'departement'])]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($data);
        Journal::enregistrer('profil.updated', $user->email, 'Informations du profil modifiées.');

        return back()->with('success', 'Profil mis à jour.');
    }

    public function password(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Le mot de passe actuel est incorrect.']);
        }

        $user->update(['password' => $data['password']]);
        Journal::enregistrer('profil.password_changed', $user->email, 'Mot de passe modifié.');

        return back()->with('success', 'Mot de passe modifié.');
    }
}
