<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MikrotikRule;
use App\Models\User;
use App\Services\MikrotikRestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MikrotikRuleController extends Controller
{
    public function __construct(private readonly MikrotikRestService $mikrotik)
    {
    }

    public function index(): View
    {
        $defaultRule = $this->ensureDefaultRuleExists();

        $rules = MikrotikRule::query()
            ->with('user:id,id_angkatan,name,username,role,team_name,is_active')
            ->where('is_default', false)
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        return view('admin.mikrotik-rules.index', [
            'defaultRule' => $defaultRule,
            'rules' => $rules,
            'mikrotikEnabled' => $this->mikrotik->isEnabled(),
            'mikrotikBaseUrl' => $this->mikrotik->baseUrl(),
        ]);
    }

    public function create(): View
    {
        $assignedUserIds = MikrotikRule::query()
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->all();

        $availableUsers = User::query()
            ->whereNotIn('id', $assignedUserIds)
            ->orderByRaw("CASE role WHEN 'superadmin' THEN 1 WHEN 'panitia' THEN 2 WHEN 'admin' THEN 3 WHEN 'anggota' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get(['id', 'id_angkatan', 'name', 'username', 'role', 'team_name', 'is_active']);

        $rule = new MikrotikRule([
            'is_default' => false,
            'is_unlimited_speed' => false,
            'rate_limit' => '10M/10M',
            'is_unlimited_devices' => false,
            'max_devices' => 3,
            'is_active' => true,
        ]);

        return view('admin.mikrotik-rules.form', [
            'rule' => $rule,
            'isEdit' => false,
            'availableUsers' => $availableUsers,
            'mikrotikEnabled' => $this->mikrotik->isEnabled(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request, null, false);

        $rule = MikrotikRule::create([
            'user_id' => (int) $validated['user_id'],
            'is_default' => false,
            'name' => filled($validated['name'] ?? null) ? trim($validated['name']) : 'Rule Khusus',
            'is_unlimited_speed' => $validated['is_unlimited_speed'],
            'rate_limit' => $validated['is_unlimited_speed'] ? null : $validated['rate_limit'],
            'is_unlimited_devices' => $validated['is_unlimited_devices'],
            'max_devices' => $validated['is_unlimited_devices'] ? 1 : (int) $validated['max_devices'],
            'is_active' => $validated['is_active'],
            'notes' => filled($validated['notes'] ?? null) ? trim($validated['notes']) : null,
        ]);

        $rule->load('user');
        $syncNote = $this->syncRuleFeedback($rule->user, $request->boolean('disconnect_active'));

        return redirect()
            ->route('admin.mikrotik-rules.index')
            ->with('success', "Rule MikroTik untuk \"{$rule->user->name}\" berhasil ditambahkan.{$syncNote}");
    }

    public function edit(MikrotikRule $mikrotikRule): View
    {
        $mikrotikRule->load('user');

        $assignedUserIds = MikrotikRule::query()
            ->whereNotNull('user_id')
            ->where('id', '!=', $mikrotikRule->id)
            ->pluck('user_id')
            ->all();

        $availableUsers = $mikrotikRule->is_default
            ? collect()
            : User::query()
                ->whereNotIn('id', $assignedUserIds)
                ->orderByRaw("CASE role WHEN 'superadmin' THEN 1 WHEN 'panitia' THEN 2 WHEN 'admin' THEN 3 WHEN 'anggota' THEN 4 ELSE 5 END")
                ->orderBy('name')
                ->get(['id', 'id_angkatan', 'name', 'username', 'role', 'team_name', 'is_active']);

        return view('admin.mikrotik-rules.form', [
            'rule' => $mikrotikRule,
            'isEdit' => true,
            'availableUsers' => $availableUsers,
            'mikrotikEnabled' => $this->mikrotik->isEnabled(),
        ]);
    }

    public function update(Request $request, MikrotikRule $mikrotikRule): RedirectResponse
    {
        $isDefault = (bool) $mikrotikRule->is_default;
        $validated = $this->validatePayload($request, $mikrotikRule, $isDefault);

        $mikrotikRule->update([
            'user_id' => $isDefault ? null : (int) $validated['user_id'],
            'name' => filled($validated['name'] ?? null)
                ? trim($validated['name'])
                : ($isDefault ? 'Default WiFi' : 'Rule Khusus'),
            'is_unlimited_speed' => $validated['is_unlimited_speed'],
            'rate_limit' => $validated['is_unlimited_speed'] ? null : $validated['rate_limit'],
            'is_unlimited_devices' => $validated['is_unlimited_devices'],
            'max_devices' => $validated['is_unlimited_devices'] ? 1 : (int) $validated['max_devices'],
            'is_active' => $isDefault ? true : $validated['is_active'],
            'notes' => filled($validated['notes'] ?? null) ? trim($validated['notes']) : null,
        ]);

        $syncNote = '';
        if ($isDefault) {
            if ($this->mikrotik->isEnabled()) {
                try {
                    $this->mikrotik->ensureProfile($mikrotikRule->fresh());
                    $syncNote = ' Profile default MikroTik berhasil diperbarui.';
                } catch (\Throwable $e) {
                    $syncNote = ' (Peringatan sync MikroTik: '.$e->getMessage().')';
                }
            }

            return redirect()
                ->route('admin.mikrotik-rules.index')
                ->with('success', "Rule Default WiFi berhasil diperbarui.{$syncNote}");
        }

        $mikrotikRule->load('user');
        if ($mikrotikRule->user) {
            $syncNote = $this->syncRuleFeedback($mikrotikRule->user, $request->boolean('disconnect_active'));
        }

        return redirect()
            ->route('admin.mikrotik-rules.index')
            ->with('success', "Rule MikroTik berhasil diperbarui.{$syncNote}");
    }

    public function destroy(MikrotikRule $mikrotikRule): RedirectResponse
    {
        if ($mikrotikRule->is_default) {
            return back()->with('error', 'Rule Default tidak dapat dihapus. Silakan edit nilainya jika ingin mengubah.');
        }

        $user = $mikrotikRule->user;
        $label = $user?->name ?? 'User';
        $mikrotikRule->delete();

        $syncNote = $user ? $this->syncRuleFeedback($user, false) : '';

        return redirect()
            ->route('admin.mikrotik-rules.index')
            ->with('success', "Rule khusus untuk \"{$label}\" dihapus (kembali memakai Rule Default).{$syncNote}");
    }

    public function testConnection(): RedirectResponse
    {
        $result = $this->mikrotik->testConnection();

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function syncUser(Request $request, MikrotikRule $mikrotikRule): RedirectResponse
    {
        if ($mikrotikRule->is_default) {
            if (! $this->mikrotik->isEnabled()) {
                return back()->with('error', 'Aktifkan MIKROTIK_ENABLED=true di .env untuk sinkronisasi.');
            }
            try {
                $this->mikrotik->ensureProfile($mikrotikRule);

                return back()->with('success', "Profile default \"{$mikrotikRule->mikrotikProfileName()}\" berhasil disinkronkan ke MikroTik.");
            } catch (\Throwable $e) {
                return back()->with('error', 'Gagal sinkronisasi profile default: '.$e->getMessage());
            }
        }

        $mikrotikRule->load('user');
        if (! $mikrotikRule->user) {
            return back()->with('error', 'User tidak ditemukan untuk rule ini.');
        }

        $res = $this->mikrotik->syncUserRule($mikrotikRule->user, null, $request->boolean('disconnect_active'));

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function setup(Request $request): View
    {
        $hotspotLoginUrl = route('hotspot.login');
        $laravelHost = $request->getHost();
        $laravelServerIp = filter_var($laravelHost, FILTER_VALIDATE_IP) ? $laravelHost : '192.168.88.10';

        return view('admin.mikrotik-rules.setup', [
            'hotspotLoginUrl' => $hotspotLoginUrl,
            'laravelHost' => $laravelHost,
            'laravelServerIp' => $laravelServerIp,
            'routerOsScript' => $this->mikrotik->generateRouterOsScript($laravelHost, $laravelServerIp),
            'loginHtml' => $this->mikrotik->generateLoginHtml($hotspotLoginUrl),
            'mikrotikEnabled' => $this->mikrotik->isEnabled(),
            'mikrotikBaseUrl' => $this->mikrotik->baseUrl(),
        ]);
    }

    public function downloadLoginHtml(): Response
    {
        $html = $this->mikrotik->generateLoginHtml(route('hotspot.login'));

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="login.html"',
        ]);
    }

    private function ensureDefaultRuleExists(): MikrotikRule
    {
        return MikrotikRule::firstOrCreate(
            ['is_default' => true, 'user_id' => null],
            [
                'name' => 'Default WiFi',
                'is_unlimited_speed' => false,
                'rate_limit' => MikrotikRule::DEFAULT_RATE_LIMIT,
                'is_unlimited_devices' => false,
                'max_devices' => MikrotikRule::DEFAULT_MAX_DEVICES,
                'is_active' => true,
                'notes' => 'Aturan bawaan otomatis untuk semua user yang tidak memiliki rule khusus.',
            ]
        );
    }

    private function validatePayload(Request $request, ?MikrotikRule $existing, bool $isDefault): array
    {
        $isUnlimitedSpeed = $request->boolean('is_unlimited_speed');
        $isUnlimitedDevices = $request->boolean('is_unlimited_devices');

        $rules = [
            'name' => ['nullable', 'string', 'max:100'],
            'rate_limit' => [
                $isUnlimitedSpeed ? 'nullable' : 'required',
                'string',
                'max:64',
                'regex:/^[0-9]+(\.[0-9]+)?[kKmMgG]?\/[0-9]+(\.[0-9]+)?[kKmMgG]?(\s+[0-9kKmMgG\/.]+)*$/',
            ],
            'max_devices' => [
                $isUnlimitedDevices ? 'nullable' : 'required',
                'integer',
                'min:1',
                'max:500',
            ],
            'notes' => ['nullable', 'string', 'max:255'],
        ];

        if (! $isDefault) {
            $rules['user_id'] = [
                'required',
                'integer',
                'exists:users,id',
                Rule::unique('mikrotik_rules', 'user_id')->ignore($existing?->id),
            ];
        }

        $validated = $request->validate($rules, [
            'user_id.required' => 'Pilih user yang akan diberi rule khusus.',
            'user_id.unique' => 'User ini sudah terdaftar di Mikrotik Rules. Silakan edit rule yang ada.',
            'rate_limit.required' => 'Limit speed wajib diisi jika tidak memilih Unlimited.',
            'rate_limit.regex' => 'Format limit speed harus mengikuti format MikroTik rx/tx, contoh: 5M/5M, 10M/20M, atau 512k/2M.',
            'max_devices.required' => 'Limit max device wajib diisi jika tidak memilih Unlimited.',
            'max_devices.min' => 'Minimal 1 perangkat.',
        ]);

        $validated['is_unlimited_speed'] = $isUnlimitedSpeed;
        $validated['is_unlimited_devices'] = $isUnlimitedDevices;
        $validated['is_active'] = $isDefault ? true : $request->boolean('is_active');
        $validated['rate_limit'] = isset($validated['rate_limit']) ? trim((string) $validated['rate_limit']) : null;

        return $validated;
    }

    private function syncRuleFeedback(User $user, bool $disconnectActive): string
    {
        if (! $this->mikrotik->isEnabled()) {
            return '';
        }

        $res = $this->mikrotik->syncUserRule($user, null, $disconnectActive);

        if ($res['ok']) {
            return ' '.$res['message'];
        }

        return ' (Peringatan sync MikroTik: '.$res['message'].')';
    }
}
