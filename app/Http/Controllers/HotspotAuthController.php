<?php

namespace App\Http\Controllers;

use App\Exceptions\MikrotikDeviceLimitException;
use App\Models\MikrotikRule;
use App\Models\User;
use App\Services\MikrotikRestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class HotspotAuthController extends Controller
{
    public function __construct(private readonly MikrotikRestService $mikrotik)
    {
    }

    public function showLogin(Request $request): View
    {
        $defaultRule = MikrotikRule::defaultRule();

        return view('hotspot.login', [
            'wifiSsid' => (string) config('mikrotik.wifi_ssid', 'MS Robotics WiFi'),
            'defaultRule' => $defaultRule,
            'mikrotikParams' => [
                'mac' => (string) $request->query('mac', old('mac', '')),
                'ip' => (string) $request->query('ip', old('ip', $request->ip())),
                'link_login_only' => $this->sanitizeHttpUrl((string) $request->query('link_login_only', old('link_login_only', ''))),
                'link_logout' => $this->sanitizeHttpUrl((string) $request->query('link_logout', old('link_logout', ''))),
                'dst' => $this->sanitizeHttpUrl((string) $request->query('dst', old('dst', ''))),
                'mikrotik_error' => trim((string) $request->query('mikrotik_error', '')),
            ],
        ]);
    }

    public function login(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'mac' => ['nullable', 'string', 'max:64'],
            'ip' => ['nullable', 'string', 'max:64'],
            'link_login_only' => ['nullable', 'string', 'max:500'],
            'link_logout' => ['nullable', 'string', 'max:500'],
            'dst' => ['nullable', 'string', 'max:1000'],
        ], [
            'login.required' => 'ID Angkatan, username, atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $login = trim($validated['login']);
        $user = User::query()
            ->where('username', $login)
            ->orWhere('id_angkatan', $login)
            ->orWhere(function ($q) use ($login) {
                $q->whereNotNull('email')->where('email', $login);
            })
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['login' => 'ID Angkatan / username / email atau password salah.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['login' => 'Akun Anda sedang dinonaktifkan oleh admin.']);
        }

        $rule = MikrotikRule::resolveForUser($user);
        $clientMac = trim((string) ($validated['mac'] ?? '')) ?: null;
        $clientIp = trim((string) ($validated['ip'] ?? '')) ?: $request->ip();
        $linkLoginOnly = $this->sanitizeHttpUrl((string) ($validated['link_login_only'] ?? ''));
        $linkLogout = $this->sanitizeHttpUrl((string) ($validated['link_logout'] ?? ''));
        $dst = $this->sanitizeHttpUrl((string) ($validated['dst'] ?? ''));

        try {
            $provision = $this->mikrotik->provisionHotspotLogin($user, $rule, $clientMac);
        } catch (MikrotikDeviceLimitException $e) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['login' => $e->getMessage()]);
        } catch (Throwable $e) {
            Log::error('MikroTik Hotspot provisioning failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->except('password'))
                ->withErrors(['login' => 'Gagal memproses login ke router MikroTik. '.$e->getMessage()]);
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        $request->session()->put('hotspot_session', [
            'mac' => $clientMac,
            'ip' => $clientIp,
            'link_logout' => $linkLogout,
            'dst' => $dst,
            'mikrotik_username' => $provision['mikrotik_username'],
            'profile_name' => $provision['profile_name'],
            'synced' => $provision['synced'],
            'active_devices' => $provision['active_devices'],
            'logged_in_at' => now()->toIso8601String(),
            'rule' => [
                'id' => $rule->id,
                'name' => $rule->name ?: ($rule->is_default ? 'Default WiFi' : 'Rule Khusus'),
                'is_default' => (bool) $rule->is_default,
                'is_unlimited_speed' => (bool) $rule->is_unlimited_speed,
                'speed_label' => $rule->speedLabel(),
                'is_unlimited_devices' => (bool) $rule->is_unlimited_devices,
                'device_label' => $rule->deviceLabel(),
                'max_devices' => (int) $rule->max_devices,
            ],
        ]);

        // Jika datang dari Captive Portal MikroTik (ada link_login_only), kirim form POST otomatis ke MikroTik
        // agar MikroTik membuka akses internet lalu mengarahkan ke Splash Screen (/hotspot/success).
        if ($linkLoginOnly !== '') {
            return view('hotspot.connecting', [
                'wifiSsid' => (string) config('mikrotik.wifi_ssid', 'MS Robotics WiFi'),
                'linkLoginOnly' => $linkLoginOnly,
                'mikrotikUsername' => $provision['mikrotik_username'],
                'ephemeralPassword' => $provision['ephemeral_password'],
                'successUrl' => route('hotspot.success'),
                'user' => $user,
            ]);
        }

        return redirect()->route('hotspot.success');
    }

    public function success(Request $request): View
    {
        $user = $request->user();
        $rule = MikrotikRule::resolveForUser($user);
        $hotspotSession = (array) $request->session()->get('hotspot_session', []);

        return view('hotspot.success', [
            'wifiSsid' => (string) config('mikrotik.wifi_ssid', 'MS Robotics WiFi'),
            'user' => $user,
            'rule' => $rule,
            'hotspotSession' => $hotspotSession,
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hotspotSession = (array) $request->session()->get('hotspot_session', []);
        $linkLogout = $this->sanitizeHttpUrl((string) ($hotspotSession['link_logout'] ?? ''));

        if ($user && $this->mikrotik->isEnabled()) {
            try {
                $mtUser = (string) ($hotspotSession['mikrotik_username'] ?? $this->mikrotik->mikrotikUsernameFor($user));
                $clientMac = filled($hotspotSession['mac'] ?? null) ? (string) $hotspotSession['mac'] : null;
                $this->mikrotik->disconnectUserSessions($mtUser, $clientMac);
            } catch (Throwable $e) {
                Log::warning('MikroTik Hotspot disconnect on logout failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($linkLogout !== '') {
            return redirect()->away($linkLogout);
        }

        return redirect()
            ->route('hotspot.login')
            ->with('success', 'Anda telah keluar dari WiFi Hotspot.');
    }

    private function sanitizeHttpUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (! preg_match('/^https?:\/\//i', $url)) {
            return '';
        }

        return $url;
    }
}
