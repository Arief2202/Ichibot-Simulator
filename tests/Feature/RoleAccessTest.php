<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username): User
    {
        return User::create([
            'name' => ucfirst($username),
            'username' => $username,
            'email' => "{$username}@example.test",
            'password' => bcrypt('secret123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_superadmin_can_access_tracks_users_battles_and_play(): void
    {
        $user = $this->makeUser('superadmin', 'super1');

        $this->actingAs($user)->get('/admin/tracks')
            ->assertOk()
            ->assertSee('ms-navbar')
            ->assertSee('>Home<', false)
            ->assertSee('>Battle<', false)
            ->assertSee('>Tracks<', false)
            ->assertSee('>Users<', false)
            ->assertSee('>Profile<', false)
            ->assertSee('>Logout<', false);
        $this->actingAs($user)->get('/admin/users')->assertOk()->assertSee('ms-navbar');
        $this->actingAs($user)->get('/panitia/battles')->assertOk()->assertSee('ms-navbar')->assertSee('>Profile<', false);
        $this->actingAs($user)->get('/maps')
            ->assertOk()
            ->assertSee('ms-navbar')
            ->assertSee('Pilih Lintasan')
            ->assertDontSee('Pilih arena lintasan yang tersedia');
    }

    public function test_panitia_can_access_tracks_battles_and_play_but_not_users(): void
    {
        $user = $this->makeUser('panitia', 'panitia1');

        $this->actingAs($user)->get('/admin/tracks')
            ->assertOk()
            ->assertSee('>Battle<', false)
            ->assertSee('>Tracks<', false)
            ->assertSee('>Profile<', false)
            ->assertDontSee('>Users<', false);
        $this->actingAs($user)->get('/panitia/battles')->assertOk()->assertSee('ms-navbar');
        $this->actingAs($user)->get('/maps')->assertOk()->assertDontSee('>Users<', false);
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_access_users_and_play_but_not_tracks_or_battles(): void
    {
        $super = $this->makeUser('superadmin', 'super1');
        $panitia = $this->makeUser('panitia', 'panitia1');
        $admin = $this->makeUser('admin', 'admin1');
        $anggota = $this->makeUser('anggota', 'anggota1');

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/users/create')->assertOk()->assertDontSee('name="role"', false);
        $this->actingAs($admin)->get('/maps')->assertOk();
        $this->actingAs($admin)->get('/admin/tracks')->assertForbidden();
        $this->actingAs($admin)->get('/panitia/battles')->assertForbidden();

        // Admin cannot edit/delete superadmin, panitia, or admin accounts
        $this->actingAs($admin)->get("/admin/users/{$super->id}/edit")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/users/{$super->id}")->assertForbidden();
        $this->actingAs($admin)->get("/admin/users/{$panitia->id}/edit")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/users/{$panitia->id}")->assertForbidden();

        // Admin can edit anggota without role field, and creating a user always forces role = anggota
        $this->actingAs($admin)->get("/admin/users/{$anggota->id}/edit")->assertOk()->assertDontSee('name="role"', false);
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Baru Dari Admin',
            'username' => 'barudariadmin',
            'email' => 'barudariadmin@example.test',
            'role' => 'panitia', // forged payload must be ignored
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/admin/users');

        $created = User::where('username', 'barudariadmin')->firstOrFail();
        $this->assertSame('anggota', $created->role);

        // Even if Admin forges role on update of anggota, role stays anggota
        $this->actingAs($admin)->put("/admin/users/{$anggota->id}", [
            'name' => 'Anggota Updated',
            'username' => 'anggota1',
            'email' => 'anggota1@example.test',
            'role' => 'superadmin',
            'is_active' => '1',
        ])->assertRedirect('/admin/users');

        $this->assertSame('anggota', $anggota->fresh()->role);
    }

    public function test_anggota_can_only_play_and_cannot_access_management_panels(): void
    {
        $anggota = $this->makeUser('anggota', 'anggota1');

        $this->actingAs($anggota)->get('/maps')->assertOk();
        $this->actingAs($anggota)->get('/admin/tracks')->assertForbidden();
        $this->actingAs($anggota)->get('/admin/users')->assertForbidden();
        $this->actingAs($anggota)->get('/panitia/battles')->assertForbidden();

        // Root / renders login page for guest, and /login is not a route
        $this->app['auth']->logout();
        $this->get('/')
            ->assertOk()
            ->assertSee('MS Robotics')
            ->assertSee('Robot Simulator')
            ->assertSee('Masuk dengan ID Angkatan Robotika')
            ->assertSee('>ID Angkatan</label>', false)
            ->assertDontSee('Contoh:')
            ->assertSee('Bermain Sebagai Tamu')
            ->assertDontSee('Akun Default');
        $this->get('/login')->assertNotFound();

        // Guest sees warning popup on /maps; logged-in anggota does not
        $this->get('/maps')
            ->assertOk()
            ->assertSee('guestWarningModal')
            ->assertSee('Jika bermain sebagai tamu akan ada potensi plan hilang!, hubungi admin untuk menjadi anggota');

        $this->actingAs($anggota)->get('/maps')
            ->assertOk()
            ->assertDontSee('guestWarningModal');
    }
}
