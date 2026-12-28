<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));

        $users = User::query()
            ->withCount('simulatorState')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('id_angkatan', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('team_name', 'like', "%{$q}%")
                        ->orWhere('nis', 'like', "%{$q}%")
                        ->orWhere('nisn', 'like', "%{$q}%");
                });
            })
            ->when(in_array($role, User::ROLES, true), fn ($query) => $query->where('role', $role))
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 1 WHEN 'panitia' THEN 2 WHEN 'admin' THEN 3 WHEN 'anggota' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();

        return view('admin.users.index', compact('users', 'q', 'role'));
    }

    public function create(Request $request): View
    {
        $user = new User([
            'role' => 'anggota',
            'is_active' => true,
        ]);

        return view('admin.users.form', [
            'user' => $user,
            'isEdit' => false,
            'canSelectRole' => $request->user()->isSuperadmin(),
            'assignableRoles' => $this->assignableRolesFor($request->user()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $isSuperadmin = $actor->isSuperadmin();

        $rules = [
            'id_angkatan' => ['nullable', 'string', 'max:20', Rule::unique('users', 'id_angkatan')],
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'team_name' => ['nullable', 'string', 'max:100'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'nis' => ['nullable', 'string', 'max:32'],
            'nisn' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];

        if ($isSuperadmin) {
            $rules['role'] = ['required', Rule::in(User::ROLES)];
        }

        $validated = $request->validate($rules);

        $user = User::create([
            'id_angkatan' => filled($validated['id_angkatan'] ?? null) ? trim($validated['id_angkatan']) : null,
            'name' => $validated['name'],
            'username' => strtolower($validated['username']),
            'email' => filled($validated['email'] ?? null) ? strtolower(trim($validated['email'])) : null,
            'role' => $isSuperadmin ? $validated['role'] : 'anggota',
            'team_name' => filled($validated['team_name'] ?? null) ? trim($validated['team_name']) : null,
            'is_active' => $request->boolean('is_active'),
            'password' => Hash::make($validated['password']),
            'tempat_lahir' => filled($validated['tempat_lahir'] ?? null) ? trim($validated['tempat_lahir']) : null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'nis' => filled($validated['nis'] ?? null) ? trim($validated['nis']) : null,
            'nisn' => filled($validated['nisn'] ?? null) ? trim($validated['nisn']) : null,
            'alamat' => filled($validated['alamat'] ?? null) ? trim($validated['alamat']) : null,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "User \"{$user->name}\" berhasil ditambahkan.");
    }

    public function edit(Request $request, User $user): View
    {
        $actor = $request->user();
        $this->ensureCanManageTarget($actor, $user);

        return view('admin.users.form', [
            'user' => $user,
            'isEdit' => true,
            'canSelectRole' => $actor->isSuperadmin(),
            'assignableRoles' => $this->assignableRolesFor($actor),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $this->ensureCanManageTarget($actor, $user);

        $isSuperadmin = $actor->isSuperadmin();
        $isSelf = $actor->id === $user->id;

        $rules = [
            'id_angkatan' => ['nullable', 'string', 'max:20', Rule::unique('users', 'id_angkatan')->ignore($user->id)],
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_.-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'team_name' => ['nullable', 'string', 'max:100'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'nis' => ['nullable', 'string', 'max:32'],
            'nisn' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ];

        if ($isSuperadmin && ! $isSelf) {
            $rules['role'] = ['required', Rule::in(User::ROLES)];
        }

        $validated = $request->validate($rules);

        // Hanya Superadmin yang dapat mengubah role; Admin selalu mengelola Anggota saja
        $role = ($isSuperadmin && ! $isSelf) ? $validated['role'] : $user->role;
        $isActive = $isSelf ? true : $request->boolean('is_active');

        $payload = [
            'id_angkatan' => filled($validated['id_angkatan'] ?? null) ? trim($validated['id_angkatan']) : null,
            'name' => $validated['name'],
            'username' => strtolower($validated['username']),
            'email' => filled($validated['email'] ?? null) ? strtolower(trim($validated['email'])) : null,
            'role' => $role,
            'team_name' => filled($validated['team_name'] ?? null) ? trim($validated['team_name']) : null,
            'is_active' => $isActive,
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
            ->route('admin.users.index')
            ->with('success', "User \"{$user->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        $this->ensureCanManageTarget($actor, $user);

        if ($actor->id === $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "User \"{$name}\" berhasil dihapus.");
    }

    private function assignableRolesFor(User $actor): array
    {
        return $actor->isSuperadmin()
            ? User::ROLES
            : ['anggota'];
    }

    private function ensureCanManageTarget(User $actor, User $target): void
    {
        if (! $actor->isSuperadmin() && ! $target->isAnggota()) {
            abort(403, 'Admin hanya dapat mengelola akun Anggota.');
        }
    }
}
