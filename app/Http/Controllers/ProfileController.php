<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'team_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'nis' => ['nullable', 'string', 'max:32'],
            'nisn' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        // id_angkatan, username, role, dan is_active sengaja tidak pernah diubah dari halaman profil
        $payload = [
            'name' => trim($validated['name']),
            'team_name' => filled($validated['team_name'] ?? null) ? trim($validated['team_name']) : null,
            'email' => filled($validated['email'] ?? null) ? strtolower(trim($validated['email'])) : null,
            'tempat_lahir' => filled($validated['tempat_lahir'] ?? null) ? trim($validated['tempat_lahir']) : null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'nis' => filled($validated['nis'] ?? null) ? trim($validated['nis']) : null,
            'nisn' => filled($validated['nisn'] ?? null) ? trim($validated['nisn']) : null,
            'alamat' => filled($validated['alamat'] ?? null) ? trim($validated['alamat']) : null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Data profil Anda berhasil diperbarui.');
    }
}
