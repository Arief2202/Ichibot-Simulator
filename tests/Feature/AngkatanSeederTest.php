<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AngkatanUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AngkatanSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_angkatan_seeder_populates_207_active_anggota_and_excludes_struck_rows(): void
    {
        $this->seed(AngkatanUsersSeeder::class);

        $this->assertSame(207, User::whereNotNull('id_angkatan')->count());

        // Struck-through members from spreadsheet must NOT exist
        foreach (['13003', '13008', '13010', '14001', '14002', '15005', '16018', '17024'] as $struckId) {
            $this->assertDatabaseMissing('users', ['id_angkatan' => $struckId]);
        }

        // 07001: 22 February 2000 -> password 22022000, NIS 8495, NISN 0000117858, email null
        $u1 = User::where('id_angkatan', '07001')->firstOrFail();
        $this->assertSame('07001', $u1->username);
        $this->assertNull($u1->email);
        $this->assertSame('anggota', $u1->role);
        $this->assertSame('2000-02-22', $u1->tanggal_lahir?->format('Y-m-d'));
        $this->assertSame('8495', $u1->nis);
        $this->assertSame('0000117858', $u1->nisn);
        $this->assertTrue(Hash::check('22022000', $u1->password));

        // 07004: single >9-digit value -> NIS null, NISN 9990239553
        $u4 = User::where('id_angkatan', '07004')->firstOrFail();
        $this->assertNull($u4->nis);
        $this->assertSame('9990239553', $u4->nisn);
        $this->assertTrue(Hash::check('13111999', $u4->password));

        // 12019: "Ponorogo, 17June 2004" -> tempat Ponorogo, tgl 2004-06-17, pwd 17062004
        $u12019 = User::where('id_angkatan', '12019')->firstOrFail();
        $this->assertSame('Ponorogo', $u12019->tempat_lahir);
        $this->assertSame('2004-06-17', $u12019->tanggal_lahir?->format('Y-m-d'));
        $this->assertTrue(Hash::check('17062004', $u12019->password));

        // 18001: "Surabaya, 5 Mei 2010" -> single-digit day & month padded -> 05052010
        $u18001 = User::where('id_angkatan', '18001')->firstOrFail();
        $this->assertSame('Surabaya', $u18001->tempat_lahir);
        $this->assertSame('2010-05-05', $u18001->tanggal_lahir?->format('Y-m-d'));
        $this->assertTrue(Hash::check('05052010', $u18001->password));

        // 18019: "/0112719628" -> NIS null, NISN 0112719628
        $u18019 = User::where('id_angkatan', '18019')->firstOrFail();
        $this->assertNull($u18019->nis);
        $this->assertSame('0112719628', $u18019->nisn);

        // Login at / with username (id_angkatan) + ddmmyyyy password works even when email is null
        $this->post('/', [
            'login' => '18001',
            'password' => '05052010',
        ])->assertRedirect('/maps');
        $this->assertAuthenticatedAs($u18001);
    }

    public function test_admin_can_create_anggota_with_empty_email(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admintest',
            'email' => 'admintest@example.test',
            'password' => bcrypt('secret123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post('/admin/users', [
            'id_angkatan' => '19001',
            'name' => 'Anggota Tanpa Email',
            'username' => '19001',
            'email' => '',
            'password' => '02032026',
            'password_confirmation' => '02032026',
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '2026-03-02',
            'nis' => '260001',
            'nisn' => '0123456789',
            'alamat' => 'Jl. Contoh No. 1',
            'is_active' => '1',
        ])->assertRedirect('/admin/users');

        $created = User::where('username', '19001')->firstOrFail();
        $this->assertNull($created->email);
        $this->assertSame('anggota', $created->role);
        $this->assertSame('19001', $created->id_angkatan);
        $this->assertSame('Surabaya', $created->tempat_lahir);
    }
}
