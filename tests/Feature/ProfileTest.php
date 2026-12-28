<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_profile(): void
    {
        $this->get('/profile')->assertRedirect('/');
    }

    public function test_anggota_can_edit_own_profile_without_exposing_or_changing_id_angkatan_username_or_role(): void
    {
        $anggota = User::create([
            'id_angkatan' => '18001',
            'name' => 'Anggota Lama',
            'username' => '18001',
            'email' => null,
            'password' => Hash::make('05052010'),
            'role' => 'anggota',
            'is_active' => true,
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '2010-05-05',
            'nis' => '260024',
            'nisn' => '351560505100003',
            'alamat' => 'Alamat Lama',
        ]);

        // Page renders without id_angkatan, username, or role inputs
        $this->actingAs($anggota)->get('/profile')
            ->assertOk()
            ->assertDontSee('name="id_angkatan"', false)
            ->assertDontSee('name="username"', false)
            ->assertDontSee('name="role"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="alamat"', false)
            ->assertSee('name="tempat_lahir"', false)
            ->assertSee('name="tanggal_lahir"', false)
            ->assertSee('name="nis"', false)
            ->assertSee('name="nisn"', false);

        // Maps page shows Edit Profil button for logged-in anggota
        $this->actingAs($anggota)->get('/maps')
            ->assertOk()
            ->assertSee('/profile');

        // Updating profile saves allowed fields and ignores forged role/id_angkatan/username/is_active
        $this->actingAs($anggota)->put('/profile', [
            'name' => 'Anggota Baru',
            'team_name' => 'Tim MS Robotics',
            'email' => 'baru@example.test',
            'tempat_lahir' => 'Sidoarjo',
            'tanggal_lahir' => '2010-06-07',
            'nis' => '999001',
            'nisn' => '0109998887',
            'alamat' => 'Jl. Baru No. 99',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
            // Forged fields must be completely ignored
            'id_angkatan' => '00000',
            'username' => 'hacked',
            'role' => 'superadmin',
            'is_active' => '0',
        ])->assertRedirect('/profile');

        $fresh = $anggota->fresh();
        $this->assertSame('Anggota Baru', $fresh->name);
        $this->assertSame('Tim MS Robotics', $fresh->team_name);
        $this->assertSame('baru@example.test', $fresh->email);
        $this->assertSame('Sidoarjo', $fresh->tempat_lahir);
        $this->assertSame('2010-06-07', $fresh->tanggal_lahir?->format('Y-m-d'));
        $this->assertSame('999001', $fresh->nis);
        $this->assertSame('0109998887', $fresh->nisn);
        $this->assertSame('Jl. Baru No. 99', $fresh->alamat);
        $this->assertTrue(Hash::check('newpass123', $fresh->password));

        // Protected fields must remain untouched
        $this->assertSame('18001', $fresh->id_angkatan);
        $this->assertSame('18001', $fresh->username);
        $this->assertSame('anggota', $fresh->role);
        $this->assertTrue($fresh->is_active);
    }
}
