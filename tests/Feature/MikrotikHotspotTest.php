<?php

namespace Tests\Feature;

use App\Models\MikrotikRule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MikrotikHotspotTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username, array $extra = []): User
    {
        return User::create(array_merge([
            'id_angkatan' => $extra['id_angkatan'] ?? null,
            'name' => ucfirst($username),
            'username' => $username,
            'email' => "{$username}@example.test",
            'password' => bcrypt('secret123'),
            'role' => $role,
            'team_name' => 'MS Robotics',
            'is_active' => true,
            'tempat_lahir' => 'Surabaya',
            'tanggal_lahir' => '2008-05-12',
            'nis' => '12345',
            'nisn' => '0081234567',
            'alamat' => 'Jl. Robotika No. 1',
        ], $extra));
    }

    public function test_default_rule_is_seeded_with_5mbps_and_1_device(): void
    {
        $default = MikrotikRule::defaultRule();

        $this->assertTrue($default->exists);
        $this->assertTrue($default->is_default);
        $this->assertFalse($default->is_unlimited_speed);
        $this->assertSame('5M/5M', $default->effectiveRateLimit());
        $this->assertFalse($default->is_unlimited_devices);
        $this->assertSame(1, $default->max_devices);
        $this->assertSame('1', $default->effectiveSharedUsers());

        $anggota = $this->makeUser('anggota', '18001', ['id_angkatan' => '18001']);
        $resolved = MikrotikRule::resolveForUser($anggota);

        $this->assertTrue($resolved->is_default);
        $this->assertSame('5M/5M', $resolved->effectiveRateLimit());
        $this->assertSame(1, $resolved->max_devices);
    }

    public function test_only_superadmin_can_access_mikrotik_rules_management(): void
    {
        $super = $this->makeUser('superadmin', 'super1');
        $panitia = $this->makeUser('panitia', 'panitia1');
        $admin = $this->makeUser('admin', 'admin1');
        $anggota = $this->makeUser('anggota', 'anggota1');

        $this->actingAs($super)->get('/admin/mikrotik-rules')
            ->assertOk()
            ->assertSee('MikroTik Hotspot Rules')
            ->assertSee('5M/5M')
            ->assertSee('1 Perangkat')
            ->assertSee('>Mikrotik<', false);

        $this->actingAs($super)->get('/admin/mikrotik-rules/setup')->assertOk()->assertSee('RouterOS v7');
        $this->actingAs($super)->get('/admin/mikrotik-rules/download-login-html')
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="login.html"')
            ->assertSee('$(link-login-only)', false);

        foreach ([$panitia, $admin, $anggota] as $user) {
            $this->actingAs($user)->get('/admin/mikrotik-rules')->assertForbidden();
            $this->actingAs($user)->get('/admin/mikrotik-rules/create')->assertForbidden();
            $this->actingAs($user)->get('/admin/mikrotik-rules/setup')->assertForbidden();
        }

        // Navbar link only visible to superadmin
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertDontSee('>Mikrotik<', false);
        $this->actingAs($panitia)->get('/admin/tracks')->assertOk()->assertDontSee('>Mikrotik<', false);
    }

    public function test_superadmin_can_crud_custom_rules_and_edit_default_rule(): void
    {
        config()->set('mikrotik.enabled', false);

        $super = $this->makeUser('superadmin', 'super1');
        $vip = $this->makeUser('anggota', 'vipuser', ['id_angkatan' => '17001', 'name' => 'Pembina VIP']);

        // Create custom unlimited speed + 5 devices rule
        $this->actingAs($super)->post('/admin/mikrotik-rules', [
            'user_id' => $vip->id,
            'name' => 'VIP Unlimited',
            'is_unlimited_speed' => '1',
            'max_devices' => 5,
            'is_active' => '1',
            'notes' => 'Laptop + HP + Tablet',
        ])->assertRedirect('/admin/mikrotik-rules');

        $resolved = MikrotikRule::resolveForUser($vip);
        $this->assertFalse($resolved->is_default);
        $this->assertTrue($resolved->is_unlimited_speed);
        $this->assertSame('', $resolved->effectiveRateLimit());
        $this->assertSame(5, $resolved->max_devices);
        $this->assertSame('5', $resolved->effectiveSharedUsers());

        // Deactivating custom rule falls back to default rule
        $this->actingAs($super)->put("/admin/mikrotik-rules/{$resolved->id}", [
            'user_id' => $vip->id,
            'name' => 'VIP Nonaktif',
            'is_unlimited_speed' => '1',
            'max_devices' => 5,
        ])->assertRedirect('/admin/mikrotik-rules');

        $fallback = MikrotikRule::resolveForUser($vip);
        $this->assertTrue($fallback->is_default);
        $this->assertSame('5M/5M', $fallback->effectiveRateLimit());

        // Default rule cannot be deleted
        $defaultRule = MikrotikRule::defaultRule();
        $this->actingAs($super)->delete("/admin/mikrotik-rules/{$defaultRule->id}")
            ->assertRedirect();
        $this->assertDatabaseHas('mikrotik_rules', ['id' => $defaultRule->id, 'is_default' => true]);

        // Custom rule can be deleted
        $this->actingAs($super)->delete("/admin/mikrotik-rules/{$resolved->id}")
            ->assertRedirect('/admin/mikrotik-rules');
        $this->assertDatabaseMissing('mikrotik_rules', ['id' => $resolved->id]);
    }

    public function test_hotspot_login_shows_splash_screen_with_complete_user_identity(): void
    {
        config()->set('mikrotik.enabled', false);

        $anggota = $this->makeUser('anggota', '18099', [
            'id_angkatan' => '18099',
            'name' => 'Budi Santoso',
            'team_name' => 'Tim Ichibot Alpha',
            'email' => 'budi@ichibot.test',
            'nis' => '2026001',
            'nisn' => '0099887766',
            'tempat_lahir' => 'Yogyakarta',
            'tanggal_lahir' => '2009-08-17',
            'alamat' => 'Jl. Kaliurang KM 5',
        ]);

        $this->get('/hotspot/login')->assertOk()->assertSee('Portal Login WiFi Hotspot');

        $this->post('/hotspot/login', [
            'login' => '18099',
            'password' => 'secret123',
            'ip' => '192.168.88.55',
            'mac' => 'AA:BB:CC:DD:EE:01',
        ])->assertRedirect('/hotspot/success');

        $this->get('/hotspot/success')
            ->assertOk()
            ->assertSee('Koneksi WiFi Berhasil Aktif')
            ->assertSee('Budi Santoso')
            ->assertSee('18099')
            ->assertSee('Tim Ichibot Alpha')
            ->assertSee('budi@ichibot.test')
            ->assertSee('2026001')
            ->assertSee('0099887766')
            ->assertSee('Yogyakarta, 17-08-2009')
            ->assertSee('Jl. Kaliurang KM 5')
            ->assertSee('5M/5M')
            ->assertSee('1 Perangkat')
            ->assertSee('192.168.88.55')
            ->assertSee('AA:BB:CC:DD:EE:01');
    }

    public function test_hotspot_login_provisions_routeros_v7_rest_api_for_default_user(): void
    {
        config()->set('mikrotik.enabled', true);
        config()->set('mikrotik.scheme', 'http');
        config()->set('mikrotik.host', '192.168.88.1');
        config()->set('mikrotik.port', 80);
        config()->set('mikrotik.username', 'laravel-api');
        config()->set('mikrotik.password', 'router-secret');

        $this->makeUser('anggota', '18001', ['id_angkatan' => '18001', 'name' => 'Siswa Default']);

        Http::preventStrayRequests();
        Http::fake(function (HttpClientRequest $req) {
            $path = parse_url($req->url(), PHP_URL_PATH);

            if ($path === '/rest/ip/hotspot/active' && $req->method() === 'GET') {
                return Http::response([], 200);
            }
            if ($path === '/rest/ip/hotspot/user/profile' && $req->method() === 'GET') {
                return Http::response([], 200);
            }
            if ($path === '/rest/ip/hotspot/user/profile' && $req->method() === 'PUT') {
                return Http::response(['.id' => '*1', 'name' => $req['name']], 200);
            }
            if ($path === '/rest/ip/hotspot/user' && $req->method() === 'GET') {
                return Http::response([], 200);
            }
            if ($path === '/rest/ip/hotspot/user' && $req->method() === 'PUT') {
                return Http::response(['.id' => '*2', 'name' => $req['name']], 200);
            }

            return Http::response(['error' => 'Unexpected request: '.$req->method().' '.$req->url()], 500);
        });

        $response = $this->post('/hotspot/login', [
            'login' => '18001',
            'password' => 'secret123',
            'mac' => '11:22:33:44:55:01',
            'ip' => '192.168.88.20',
            'link_login_only' => 'http://192.168.88.1/login',
        ]);

        $response->assertOk()
            ->assertSee('http://192.168.88.1/login', false)
            ->assertSee('name="username" value="18001"', false)
            ->assertSee(route('hotspot.success'), false);

        Http::assertSent(function (HttpClientRequest $req) {
            return $req->method() === 'PUT'
                && parse_url($req->url(), PHP_URL_PATH) === '/rest/ip/hotspot/user/profile'
                && $req['rate-limit'] === '5M/5M'
                && $req['shared-users'] === '1';
        });

        Http::assertSent(function (HttpClientRequest $req) {
            return $req->method() === 'PUT'
                && parse_url($req->url(), PHP_URL_PATH) === '/rest/ip/hotspot/user'
                && $req['name'] === '18001'
                && $req['profile'] === 'ichibot-5m-5m-d1'
                && $req['password'] !== 'secret123'; // password asli Laravel tidak dikirim ke MikroTik
        });
    }

    public function test_hotspot_login_blocks_default_user_when_max_device_limit_reached(): void
    {
        config()->set('mikrotik.enabled', true);
        config()->set('mikrotik.scheme', 'http');
        config()->set('mikrotik.host', '192.168.88.1');
        config()->set('mikrotik.port', 80);

        $this->makeUser('anggota', '18001', ['id_angkatan' => '18001', 'name' => 'Siswa Default']);

        Http::preventStrayRequests();
        Http::fake([
            'http://192.168.88.1/rest/ip/hotspot/active*' => Http::response([
                ['.id' => '*A1', 'user' => '18001', 'mac-address' => '11:22:33:44:55:01'],
            ], 200),
        ]);

        // Device ke-2 (MAC berbeda) ditolak karena max_devices default = 1
        $this->from('/hotspot/login')->post('/hotspot/login', [
            'login' => '18001',
            'password' => 'secret123',
            'mac' => '11:22:33:44:55:02',
            'ip' => '192.168.88.21',
        ])->assertRedirect('/hotspot/login')
            ->assertSessionHasErrors('login');
    }

    public function test_hotspot_login_allows_special_rule_unlimited_speed_multi_device_and_disconnects_on_logout(): void
    {
        config()->set('mikrotik.enabled', true);
        config()->set('mikrotik.scheme', 'http');
        config()->set('mikrotik.host', '192.168.88.1');
        config()->set('mikrotik.port', 80);

        $specialUser = $this->makeUser('panitia', 'panitia_vip', ['id_angkatan' => '15001', 'name' => 'Panitia Unlimited']);

        MikrotikRule::create([
            'user_id' => $specialUser->id,
            'is_default' => false,
            'name' => 'Panitia Unlimited',
            'is_unlimited_speed' => true,
            'rate_limit' => null,
            'is_unlimited_devices' => false,
            'max_devices' => 3,
            'is_active' => true,
        ]);

        Http::preventStrayRequests();
        Http::fake(function (HttpClientRequest $req) {
            $path = parse_url($req->url(), PHP_URL_PATH);

            if ($path === '/rest/ip/hotspot/active' && $req->method() === 'GET') {
                return Http::response([
                    ['.id' => '*B1', 'user' => 'panitia_vip', 'mac-address' => 'AA:AA:AA:AA:AA:01'],
                    ['.id' => '*B2', 'user' => 'panitia_vip', 'mac-address' => 'AA:AA:AA:AA:AA:02'],
                ], 200);
            }
            if ($path === '/rest/ip/hotspot/user/profile' && $req->method() === 'GET') {
                return Http::response([], 200);
            }
            if ($path === '/rest/ip/hotspot/user/profile' && $req->method() === 'PUT') {
                return Http::response(['.id' => '*3', 'name' => $req['name']], 200);
            }
            if ($path === '/rest/ip/hotspot/user' && $req->method() === 'GET') {
                return Http::response([], 200);
            }
            if ($path === '/rest/ip/hotspot/user' && $req->method() === 'PUT') {
                return Http::response(['.id' => '*4', 'name' => $req['name']], 200);
            }
            if ($path === '/rest/ip/hotspot/active/*B2' && $req->method() === 'DELETE') {
                return Http::response([], 200);
            }

            return Http::response(['error' => 'Unexpected request: '.$req->method().' '.$req->url()], 500);
        });

        // Device ke-2 (MAC ...02) login saat ada 1 device lain (...01) -> lolos karena max_devices = 3
        $this->post('/hotspot/login', [
            'login' => 'panitia_vip',
            'password' => 'secret123',
            'mac' => 'AA:AA:AA:AA:AA:02',
            'ip' => '192.168.88.30',
        ])->assertRedirect('/hotspot/success');

        Http::assertSent(function (HttpClientRequest $req) {
            return $req->method() === 'PUT'
                && parse_url($req->url(), PHP_URL_PATH) === '/rest/ip/hotspot/user/profile'
                && $req['rate-limit'] === ''
                && $req['shared-users'] === '3';
        });

        // Logout memutus hanya sesi MAC perangkat ini (*B2), bukan perangkat lain (*B1)
        $this->post('/hotspot/logout')->assertRedirect('/hotspot/login');

        Http::assertSent(fn (HttpClientRequest $req) => $req->method() === 'DELETE' && parse_url($req->url(), PHP_URL_PATH) === '/rest/ip/hotspot/active/*B2');
        Http::assertNotSent(fn (HttpClientRequest $req) => $req->method() === 'DELETE' && parse_url($req->url(), PHP_URL_PATH) === '/rest/ip/hotspot/active/*B1');
    }
}
