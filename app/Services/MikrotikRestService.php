<?php

namespace App\Services;

use App\Exceptions\MikrotikDeviceLimitException;
use App\Models\MikrotikRule;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MikrotikRestService
{
    public function isEnabled(): bool
    {
        return (bool) config('mikrotik.enabled', false);
    }

    public function baseUrl(): string
    {
        $scheme = strtolower((string) config('mikrotik.scheme', 'http'));
        $scheme = in_array($scheme, ['http', 'https'], true) ? $scheme : 'http';
        $host = trim((string) config('mikrotik.host', '192.168.88.1'));
        $port = (int) config('mikrotik.port', $scheme === 'https' ? 443 : 80);

        $defaultPort = ($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80);
        $portPart = $defaultPort ? '' : ":{$port}";

        return "{$scheme}://{$host}{$portPart}/rest";
    }

    public function mikrotikUsernameFor(User $user): string
    {
        $raw = filled($user->username)
            ? (string) $user->username
            : (filled($user->id_angkatan) ? (string) $user->id_angkatan : 'user_'.$user->id);

        return trim($raw);
    }

    protected function client(): PendingRequest
    {
        $req = Http::baseUrl($this->baseUrl())
            ->withBasicAuth(
                (string) config('mikrotik.username', 'laravel-api'),
                (string) config('mikrotik.password', '')
            )
            ->acceptJson()
            ->asJson()
            ->timeout(max(2, (int) config('mikrotik.timeout', 8)));

        if (! (bool) config('mikrotik.verify_ssl', false)) {
            $req = $req->withoutVerifying();
        }

        return $req;
    }

    /**
     * Cek koneksi ke RouterOS v7 REST API.
     *
     * @return array{ok:bool,message:string,identity?:string,version?:string,board?:string}
     */
    public function testConnection(): array
    {
        if (! $this->isEnabled()) {
            return [
                'ok' => false,
                'message' => 'Integrasi MikroTik belum diaktifkan (MIKROTIK_ENABLED=false di .env).',
            ];
        }

        try {
            $identityRes = $this->client()->get('/system/identity');
            if (! $identityRes->successful()) {
                return [
                    'ok' => false,
                    'message' => 'Gagal terhubung ke RouterOS REST API (HTTP '.$identityRes->status().'): '.$this->extractError($identityRes->json(), $identityRes->body()),
                ];
            }

            $resourceRes = $this->client()->get('/system/resource');
            $identity = $identityRes->json('name') ?? 'MikroTik';
            $version = $resourceRes->successful() ? ($resourceRes->json('version') ?? '-') : '-';
            $board = $resourceRes->successful() ? ($resourceRes->json('board-name') ?? '-') : '-';

            return [
                'ok' => true,
                'message' => "Terhubung ke {$identity} (RouterOS {$version} · {$board}).",
                'identity' => (string) $identity,
                'version' => (string) $version,
                'board' => (string) $board,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Koneksi ke MikroTik gagal: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Ambil daftar sesi Hotspot aktif untuk username tertentu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveSessions(string $mikrotikUsername): array
    {
        $res = $this->client()->get('/ip/hotspot/active', [
            'user' => $mikrotikUsername,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Gagal membaca sesi aktif Hotspot MikroTik: '.$this->extractError($res->json(), $res->body()));
        }

        $data = $res->json();

        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    /**
     * Pastikan Hotspot User Profile sesuai rule tersedia & up-to-date di MikroTik.
     */
    public function ensureProfile(MikrotikRule $rule): array
    {
        $profileName = $rule->mikrotikProfileName();
        $rateLimit = $rule->effectiveRateLimit();
        $sharedUsers = $rule->effectiveSharedUsers();

        $res = $this->client()->get('/ip/hotspot/user/profile', [
            'name' => $profileName,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Gagal memeriksa Hotspot Profile MikroTik: '.$this->extractError($res->json(), $res->body()));
        }

        $items = $res->json();
        $existing = (is_array($items) && isset($items[0]) && is_array($items[0])) ? $items[0] : null;

        $payload = [
            'name' => $profileName,
            'rate-limit' => $rateLimit,
            'shared-users' => $sharedUsers,
        ];

        if ($existing && isset($existing['.id'])) {
            $currentRate = (string) ($existing['rate-limit'] ?? '');
            $currentShared = (string) ($existing['shared-users'] ?? '');

            if ($currentRate !== $rateLimit || $currentShared !== $sharedUsers) {
                $patch = $this->client()->patch('/ip/hotspot/user/profile/'.$existing['.id'], [
                    'rate-limit' => $rateLimit,
                    'shared-users' => $sharedUsers,
                ]);
                if (! $patch->successful()) {
                    throw new RuntimeException('Gagal memperbarui Hotspot Profile MikroTik: '.$this->extractError($patch->json(), $patch->body()));
                }
            }

            return $existing;
        }

        $create = $this->client()->put('/ip/hotspot/user/profile', $payload);
        if (! $create->successful()) {
            throw new RuntimeException('Gagal membuat Hotspot Profile MikroTik: '.$this->extractError($create->json(), $create->body()));
        }

        return is_array($create->json()) ? $create->json() : $payload;
    }

    /**
     * Buat atau perbarui user di /ip/hotspot/user agar cocok dengan profil rule terbaru.
     */
    public function upsertHotspotUser(User $user, MikrotikRule $rule, ?string $ephemeralPassword = null): array
    {
        $username = $this->mikrotikUsernameFor($user);
        $profileName = $rule->mikrotikProfileName();
        $server = trim((string) config('mikrotik.hotspot_server', 'all'));
        $ruleName = $rule->name ?: ($rule->is_default ? 'Default WiFi' : 'Custom Rule');
        $comment = sprintf(
            'Laravel:%d | %s | Rule:%s (%s, %s)',
            $user->id,
            Str::limit($user->name, 40, ''),
            Str::limit($ruleName, 30, ''),
            $rule->speedLabel(),
            $rule->deviceLabel()
        );

        $res = $this->client()->get('/ip/hotspot/user', [
            'name' => $username,
        ]);

        if (! $res->successful()) {
            throw new RuntimeException('Gagal memeriksa Hotspot User MikroTik: '.$this->extractError($res->json(), $res->body()));
        }

        $items = $res->json();
        $existing = (is_array($items) && isset($items[0]) && is_array($items[0])) ? $items[0] : null;

        $payload = [
            'profile' => $profileName,
            'disabled' => $user->is_active ? 'false' : 'true',
            'comment' => $comment,
        ];

        if ($server !== '' && strtolower($server) !== 'all') {
            $payload['server'] = $server;
        }

        if ($ephemeralPassword !== null) {
            $payload['password'] = $ephemeralPassword;
        }

        if ($existing && isset($existing['.id'])) {
            $patch = $this->client()->patch('/ip/hotspot/user/'.$existing['.id'], $payload);
            if (! $patch->successful()) {
                throw new RuntimeException('Gagal memperbarui Hotspot User MikroTik: '.$this->extractError($patch->json(), $patch->body()));
            }

            return is_array($patch->json()) ? $patch->json() : $existing;
        }

        $createPayload = array_merge([
            'name' => $username,
            'password' => $ephemeralPassword ?? Str::random(24),
        ], $payload);

        $create = $this->client()->put('/ip/hotspot/user', $createPayload);
        if (! $create->successful()) {
            throw new RuntimeException('Gagal membuat Hotspot User MikroTik: '.$this->extractError($create->json(), $create->body()));
        }

        return is_array($create->json()) ? $create->json() : $createPayload;
    }

    /**
     * Alur provisioning saat user login di Captive Portal Hotspot Laravel:
     * 1. Cek batas max device terhadap sesi aktif di MikroTik.
     * 2. Pastikan Hotspot User Profile sesuai rule tersedia.
     * 3. Buat/update Hotspot User dengan password sekali pakai (ephemeral) agar password asli Laravel tidak disimpan di MikroTik.
     *
     * @return array{synced:bool,mikrotik_username:string,ephemeral_password:string,profile_name:string,active_devices:int}
     */
    public function provisionHotspotLogin(User $user, MikrotikRule $rule, ?string $clientMac = null): array
    {
        $username = $this->mikrotikUsernameFor($user);
        $ephemeralPassword = Str::random(24);
        $profileName = $rule->mikrotikProfileName();

        if (! $this->isEnabled()) {
            return [
                'synced' => false,
                'mikrotik_username' => $username,
                'ephemeral_password' => $ephemeralPassword,
                'profile_name' => $profileName,
                'active_devices' => 1,
            ];
        }

        $activeSessions = $this->getActiveSessions($username);
        $normalizedMac = $clientMac ? strtoupper(trim($clientMac)) : null;

        $otherSessions = array_values(array_filter($activeSessions, static function (array $session) use ($normalizedMac): bool {
            if (! $normalizedMac) {
                return true;
            }
            $sessionMac = strtoupper(trim((string) ($session['mac-address'] ?? '')));

            return $sessionMac === '' || $sessionMac !== $normalizedMac;
        }));

        if (! $rule->is_unlimited_devices) {
            $maxDevices = max(1, (int) $rule->max_devices);
            if (count($otherSessions) >= $maxDevices) {
                throw new MikrotikDeviceLimitException(count($otherSessions), $maxDevices);
            }
        }

        $this->ensureProfile($rule);
        $this->upsertHotspotUser($user, $rule, $ephemeralPassword);

        return [
            'synced' => true,
            'mikrotik_username' => $username,
            'ephemeral_password' => $ephemeralPassword,
            'profile_name' => $profileName,
            'active_devices' => count($otherSessions) + 1,
        ];
    }

    /**
     * Sinkronisasi rule user ke MikroTik dari halaman Admin Superadmin.
     *
     * @return array{ok:bool,skipped?:bool,message:string,disconnected?:int}
     */
    public function syncUserRule(User $user, ?MikrotikRule $rule = null, bool $disconnectActive = false): array
    {
        if (! $this->isEnabled()) {
            return [
                'ok' => true,
                'skipped' => true,
                'message' => 'MIKROTIK_ENABLED=false, perubahan hanya disimpan di database.',
            ];
        }

        $effectiveRule = $rule ?? MikrotikRule::resolveForUser($user);

        try {
            $this->ensureProfile($effectiveRule);
            $this->upsertHotspotUser($user, $effectiveRule);

            $disconnected = 0;
            if ($disconnectActive) {
                $disconnected = $this->disconnectUserSessions($this->mikrotikUsernameFor($user));
            }

            return [
                'ok' => true,
                'message' => "Sinkronisasi ke MikroTik berhasil (Profile: {$effectiveRule->mikrotikProfileName()}).",
                'disconnected' => $disconnected,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Putuskan sesi aktif Hotspot user di MikroTik (semua perangkat atau MAC tertentu).
     */
    public function disconnectUserSessions(string $mikrotikUsername, ?string $onlyMac = null): int
    {
        if (! $this->isEnabled()) {
            return 0;
        }

        $sessions = $this->getActiveSessions($mikrotikUsername);
        $normalizedMac = $onlyMac ? strtoupper(trim($onlyMac)) : null;
        $removed = 0;

        foreach ($sessions as $session) {
            if (! isset($session['.id'])) {
                continue;
            }
            if ($normalizedMac) {
                $sMac = strtoupper(trim((string) ($session['mac-address'] ?? '')));
                if ($sMac !== $normalizedMac) {
                    continue;
                }
            }
            $del = $this->client()->delete('/ip/hotspot/active/'.$session['.id']);
            if ($del->successful()) {
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Generate isi file hotspot/login.html untuk diunggah ke MikroTik.
     */
    public function generateLoginHtml(string $hotspotLoginUrl): string
    {
        $escapedUrl = htmlspecialchars($hotspotLoginUrl, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="pragma" content="no-cache">
  <meta http-equiv="expires" content="-1">
  <title>Mengalihkan ke Portal Login WiFi...</title>
  <style>
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #0b0e14;
      color: #e2e8f0;
      font-family: system-ui, -apple-system, sans-serif;
      text-align: center;
      padding: 20px;
    }
    .box {
      max-width: 360px;
      background: #141923;
      border: 1px solid #2a3241;
      border-radius: 12px;
      padding: 24px;
    }
    button {
      margin-top: 14px;
      background: #dc3545;
      color: #fff;
      border: 0;
      padding: 10px 18px;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
    }
  </style>
</head>
<body onload="document.getElementById('redirectForm').submit();">
  <div class="box">
    <h3>MS Robotics WiFi</h3>
    <p>Mengalihkan ke halaman login Laravel...</p>
    <form id="redirectForm" method="GET" action="{$escapedUrl}">
      <input type="hidden" name="mac" value="\$(mac)">
      <input type="hidden" name="ip" value="\$(ip)">
      <input type="hidden" name="link_login_only" value="\$(link-login-only)">
      <input type="hidden" name="link_logout" value="\$(link-logout)">
      <input type="hidden" name="dst" value="\$(link-orig)">
      <input type="hidden" name="mikrotik_error" value="\$(error)">
      <button type="submit">Lanjut ke Halaman Login</button>
    </form>
  </div>
</body>
</html>
HTML;
    }

    /**
     * Generate script CLI RouterOS v7 lengkap (tanpa RADIUS, pakai REST API + Walled Garden).
     */
    public function generateRouterOsScript(string $laravelHost, string $laravelServerIp = '192.168.88.10'): string
    {
        $apiUser = (string) config('mikrotik.username', 'laravel-api');
        $hotspotServer = (string) config('mikrotik.hotspot_server', 'all');
        $scheme = strtolower((string) config('mikrotik.scheme', 'http'));
        $port = (int) config('mikrotik.port', $scheme === 'https' ? 443 : 80);
        $serviceName = $scheme === 'https' ? 'www-ssl' : 'www';

        return <<<RSC
# =====================================================================
# MikroTik RouterOS v7 — Setup Hotspot Login via Laravel (Tanpa RADIUS)
# =====================================================================

# 1. Matikan RADIUS & aktifkan metode login http-pap di Hotspot Server Profile
/ip hotspot profile set [find] use-radius=no login-by=http-pap

# 2. Buat Group & User khusus untuk REST API Laravel (akses terbatas dari IP server Laravel)
/user group add name=laravel-rest policy=read,write,api,rest-api,!local,!telnet,!ssh,!ftp,!reboot,!policy,!test,!winbox,!password,!web,!sniff,!sensitive,!romon
/user add name={$apiUser} group=laravel-rest password="GANTI_PASSWORD_KUAT_DISINI" address={$laravelServerIp}/32 comment="REST API Ichibot Laravel"

# 3. Aktifkan service REST API ({$serviceName}) dan batasi hanya dari IP server Laravel
/ip service set {$serviceName} disabled=no port={$port} address={$laravelServerIp}/32

# 4. Izinkan akses ke server Laravel sebelum login WiFi (Walled Garden)
/ip hotspot walled-garden ip add action=accept dst-address={$laravelServerIp} comment="Server Laravel Login WiFi"
/ip hotspot walled-garden add action=allow dst-host={$laravelHost} comment="Domain/Host Laravel Login WiFi"

# 5. (Opsional) Jika ada config RADIUS lama yang sudah tidak dipakai, hapus atau nonaktifkan:
# /radius disable [find]

# 6. Upload file login.html (download dari panel Laravel) ke folder:
#    Files -> hotspot/login.html (atau flash/hotspot/login.html tergantung tipe board)
#    Hotspot server aktif: {$hotspotServer}
RSC;
    }

    private function extractError(mixed $json, string $fallbackBody): string
    {
        if (is_array($json)) {
            $detail = $json['detail'] ?? $json['message'] ?? $json['error'] ?? null;
            if (is_string($detail) && $detail !== '') {
                return $detail;
            }
        }

        return Str::limit(trim($fallbackBody) ?: 'Tidak ada respons dari router.', 160);
    }
}
