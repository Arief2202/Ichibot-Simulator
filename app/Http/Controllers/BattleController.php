<?php

namespace App\Http\Controllers;

use App\Models\Battle;
use App\Models\Track;
use App\Models\User;
use App\Models\UserSimulatorState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BattleController extends Controller
{
    public function index(): View
    {
        $battles = Battle::with(['track', 'redUser', 'blueUser'])
            ->latest('id')
            ->limit(30)
            ->get();

        $tracks = Track::visible()->get();
        $peserta = User::query()
            ->where('is_active', true)
            ->orderByRaw("CASE role WHEN 'anggota' THEN 1 WHEN 'admin' THEN 2 WHEN 'panitia' THEN 3 WHEN 'superadmin' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'team_name', 'role']);

        return view('battle.index', compact('battles', 'tracks', 'peserta'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'track_id' => ['required', 'exists:tracks,id'],
            'slot_users' => ['required', 'array'],
            'slot_users.*' => ['nullable', 'exists:users,id'],
        ]);

        $track = Track::findOrFail($validated['track_id']);
        $slots = $this->buildSlotsPayload($track, $validated['slot_users']);

        if (count($slots) < 1) {
            return back()->with('error', 'Lintasan ini belum memiliki titik start.');
        }

        $assignedIds = array_values(array_filter(array_map(fn ($s) => $s['user_id'], $slots)));
        if (count($assignedIds) !== count(array_unique($assignedIds))) {
            return back()->withInput()->with('error', 'Satu user tidak boleh dipasang pada dua warna start yang sama sekaligus.');
        }

        $code = 'BTL-'.strtoupper(Str::random(4));
        while (Battle::where('code', $code)->exists()) {
            $code = 'BTL-'.strtoupper(Str::random(4));
        }

        $redSlot = collect($slots)->firstWhere('slot_id', 'red') ?? $slots[0] ?? null;
        $blueSlot = collect($slots)->firstWhere('slot_id', 'blue') ?? $slots[1] ?? null;

        // Mulai dalam status 'waiting' agar peserta menunggu aba-aba Start Bareng dari Panitia
        $battle = Battle::create([
            'code' => $code,
            'title' => $validated['title'] ?: ('Battle · '.$track->name),
            'track_id' => $track->id,
            'red_user_id' => $redSlot['user_id'] ?? null,
            'blue_user_id' => $blueSlot['user_id'] ?? null,
            'slots_json' => $slots,
            'status' => 'waiting',
            'winner_slot' => null,
            'created_by' => $request->user()->id,
        ]);

        $this->syncMetaCache($battle, [
            'race_start_seq' => 0,
            'race_go_at_ms' => null,
            'match_reset_seq' => 0,
        ]);
        $this->initializeLiveCache($battle, 0);

        return redirect()
            ->route('panitia.battles.arena', $battle->code)
            ->with('success', "Room Battle {$battle->code} siap! Tunggu peserta masuk lalu tekan \"Mulai Race\" untuk start bareng.");
    }

    public function arena(Battle $battle): View
    {
        $battle->load('track');
        $this->ensureMetaCached($battle);

        $peserta = User::query()
            ->where('is_active', true)
            ->orderByRaw("CASE role WHEN 'anggota' THEN 1 WHEN 'admin' THEN 2 WHEN 'panitia' THEN 3 WHEN 'superadmin' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'team_name', 'role']);

        // Muat Plan & Setting tersimpan dari MySQL untuk tiap peserta di slot battle
        $userIds = collect($battle->slots_json ?? [])->pluck('user_id')->filter()->map(fn ($v) => (int) $v)->unique()->values();
        $statesByUser = UserSimulatorState::whereIn('user_id', $userIds)->get()->keyBy('user_id');
        $slotStates = [];
        foreach ($battle->slots_json ?? [] as $sl) {
            $uid = (int) ($sl['user_id'] ?? 0);
            $rec = $uid ? $statesByUser->get($uid) : null;
            $slotStates[$sl['slot_id']] = $rec ? json_decode($rec->state_json, true) : null;
        }

        return view('battle.arena', [
            'battle' => $battle,
            'track' => $battle->track,
            'peserta' => $peserta,
            'slotStates' => $slotStates,
            'wsPort' => (int) env('BATTLE_WS_PORT', 8090),
        ]);
    }

    /**
     * Panitia authoritative host menyimpan milestone hasil resmi (start / finish / reset) ke MySQL.
     */
    public function syncResult(Request $request, Battle $battle): JsonResponse
    {
        $status = $request->input('status');
        $updates = [];
        if (in_array($status, ['waiting', 'active', 'finished'], true)) {
            $updates['status'] = $status;
            if ($status === 'active' && ! $battle->started_at) {
                $updates['started_at'] = now();
            } elseif ($status === 'finished') {
                $updates['finished_at'] = now();
            } elseif ($status === 'waiting') {
                $updates['started_at'] = null;
                $updates['finished_at'] = null;
            }
        }
        if ($request->has('winner_slot')) {
            $updates['winner_slot'] = $request->input('winner_slot') ?: null;
        }
        if (is_array($request->input('red_state'))) {
            $updates['red_state_json'] = $request->input('red_state');
        }
        if (is_array($request->input('blue_state'))) {
            $updates['blue_state_json'] = $request->input('blue_state');
        }

        if (! empty($updates)) {
            $battle->update($updates);
        }

        return response()->json(['ok' => true, 'status' => $battle->status, 'winner_slot' => $battle->winner_slot]);
    }

    /**
     * Panitia menekan tombol "Mulai Race (Start Bareng)" -> countdown sinkron 3-2-1-GO!
     */
    public function startRace(Request $request, Battle $battle): RedirectResponse|JsonResponse
    {
        $countdownSec = max(0, min(10, (int) $request->input('countdown', 3)));
        $nowMs = (int) round(microtime(true) * 1000);
        $goAtMs = $nowMs + ($countdownSec * 1000);

        $battle->update([
            'status' => 'active',
            'winner_slot' => null,
            'started_at' => now(),
            'finished_at' => null,
        ]);

        $meta = $this->ensureMetaCached($battle);
        $raceSeq = (int) ($meta['race_start_seq'] ?? 0) + 1;

        $this->syncMetaCache($battle, [
            'race_start_seq' => $raceSeq,
            'race_go_at_ms' => $goAtMs,
            'match_reset_seq' => (int) ($meta['match_reset_seq'] ?? 0),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => 'active',
                'race_start_seq' => $raceSeq,
                'race_go_at_ms' => $goAtMs,
                'server_time_ms' => $nowMs,
            ]);
        }

        return back()->with('success', 'Race dimulai! Countdown 3-2-1-GO dikirim ke semua peserta.');
    }

    public function updateSlots(Request $request, Battle $battle): RedirectResponse
    {
        $validated = $request->validate([
            'slot_users' => ['required', 'array'],
            'slot_users.*' => ['nullable', 'exists:users,id'],
        ]);

        $battle->load('track');
        $slots = $this->buildSlotsPayload($battle->track, $validated['slot_users']);

        $assignedIds = array_values(array_filter(array_map(fn ($s) => $s['user_id'], $slots)));
        if (count($assignedIds) !== count(array_unique($assignedIds))) {
            return back()->with('error', 'Satu user tidak boleh dipasang pada dua warna start yang sama sekaligus.');
        }

        $redSlot = collect($slots)->firstWhere('slot_id', 'red') ?? $slots[0] ?? null;
        $blueSlot = collect($slots)->firstWhere('slot_id', 'blue') ?? $slots[1] ?? null;

        $battle->update([
            'red_user_id' => $redSlot['user_id'] ?? null,
            'blue_user_id' => $blueSlot['user_id'] ?? null,
            'slots_json' => $slots,
        ]);

        $meta = $this->ensureMetaCached($battle);
        $this->syncMetaCache($battle, $meta);

        foreach ($slots as $slot) {
            $key = $this->slotCacheKey($battle->code, $slot['slot_id']);
            $existing = Cache::get($key);
            if (! $existing || (int) ($existing['user_id'] ?? 0) !== (int) ($slot['user_id'] ?? 0)) {
                Cache::put($key, $this->defaultSlotLiveState($slot, (int) (($existing['reset_seq'] ?? 0) + 1)), 7200);
            }
        }

        return back()->with('success', 'Peserta battle berhasil diperbarui.');
    }

    public function resetMatch(Battle $battle): RedirectResponse
    {
        $battle->update([
            'status' => 'waiting',
            'winner_slot' => null,
            'red_state_json' => null,
            'blue_state_json' => null,
            'started_at' => null,
            'finished_at' => null,
        ]);

        $meta = $this->ensureMetaCached($battle);
        $resetSeq = (int) ($meta['match_reset_seq'] ?? 0) + 1;

        $this->syncMetaCache($battle, [
            'race_start_seq' => (int) ($meta['race_start_seq'] ?? 0),
            'race_go_at_ms' => null,
            'match_reset_seq' => $resetSeq,
        ]);
        $this->initializeLiveCache($battle, $resetSeq);

        return back()->with('success', 'Match di-reset! Semua robot kembali ke Start dan menunggu tombol Mulai Race.');
    }

    public function closeMatch(Battle $battle): RedirectResponse
    {
        $battle->update([
            'status' => 'finished',
            'finished_at' => now(),
        ]);

        $meta = $this->ensureMetaCached($battle);
        $this->syncMetaCache($battle, $meta);

        return back()->with('success', "Battle {$battle->code} ditutup.");
    }

    public function destroy(Battle $battle): RedirectResponse
    {
        $code = $battle->code;
        foreach ($battle->slots_json ?? [] as $slot) {
            Cache::forget($this->slotCacheKey($code, $slot['slot_id']));
        }
        Cache::forget($this->metaCacheKey($code));
        $battle->delete();

        return redirect()->route('panitia.battles.index')->with('success', "Room Battle {$code} dihapus.");
    }

    public function play(Request $request, Battle $battle): View|RedirectResponse
    {
        $battle->load('track');
        $this->ensureMetaCached($battle);
        $user = $request->user();

        // Jika battle sudah ditutup/selesai/dibatalkan: hanya Panitia/Admin yang boleh mengakses;
        // peserta langsung di-redirect ke halaman Pilih Lintasan!
        if (! in_array($battle->status, ['waiting', 'active'], true)) {
            if ($user->canManageBattles()) {
                return redirect()->route('panitia.battles.arena', $battle->code);
            }

            return redirect()->route('simulator.maps')
                ->with('error', "Battle {$battle->code} sudah ditutup oleh Panitia.");
        }

        $mySlot = $battle->slotForUser($user->id);

        if (! $mySlot) {
            if ($user->canManageBattles()) {
                return redirect()->route('panitia.battles.arena', $battle->code);
            }

            return redirect()->route('simulator.maps')
                ->with('error', "Akun Anda ({$user->name}) tidak terdaftar pada Battle {$battle->code}.");
        }

        return view('simulator.index', [
            'trackSlug' => $battle->track->slug,
            'trackName' => $battle->track->name,
            'battleConfig' => [
                'code' => $battle->code,
                'title' => $battle->title,
                'status' => $battle->status,
                'slotId' => $mySlot['slot_id'],
                'slotLabel' => $mySlot['label'],
                'slotColor' => $mySlot['color'],
                'wsPort' => (int) env('BATTLE_WS_PORT', 8090),
                'telemetryUrl' => route('api.battles.telemetry', $battle->code),
                'liveUrl' => route('api.battles.live', $battle->code),
            ],
        ]);
    }

    /**
     * Hot-path Peserta Telemetry (ZERO MySQL queries on regular ticks!).
     * Accepts a batch of 30Hz keyframes (`frames[]`) for silky-smooth 60fps playback on Panitia view.
     */
    public function pushTelemetry(Request $request, string $code): JsonResponse
    {
        $meta = $this->getMetaByCode($code);
        if (! $meta) {
            return response()->json(['ok' => false, 'message' => 'Battle tidak ditemukan.'], 404);
        }

        $user = $request->user();
        $mySlot = null;
        foreach ($meta['slots'] as $sl) {
            if ((int) ($sl['user_id'] ?? 0) === $user->id) {
                $mySlot = $sl;
                break;
            }
        }
        if (! $mySlot) {
            return response()->json(['ok' => false, 'message' => 'Bukan peserta battle ini.'], 403);
        }

        $slotId = $mySlot['slot_id'];
        $event = (string) $request->input('event', 'tick');
        $status = (string) $request->input('status', 'ready');
        if (! in_array($status, ['ready', 'running', 'error', 'finished'], true)) {
            $status = 'ready';
        }

        $key = $this->slotCacheKey($code, $slotId);
        $prev = Cache::get($key) ?: $this->defaultSlotLiveState($mySlot);

        $retryCount = max(0, (int) $request->input('retryCount', $prev['retry_count'] ?? 0));
        $resetSeq = max((int) ($prev['reset_seq'] ?? 0), (int) $request->input('resetSeq', $prev['reset_seq'] ?? 0));
        if ($event === 'retry') {
            $resetSeq = max($resetSeq, (int) ($prev['reset_seq'] ?? 0) + 1);
        }

        // Merge incoming 30Hz keyframe batch into a small ring buffer (last 40 frames ~ 1.3s)
        $recentFrames = ($event === 'retry' || $event === 'ready')
            ? []
            : ($prev['recent_frames'] ?? []);

        $incomingFrames = $request->input('frames');
        if (is_array($incomingFrames) && count($incomingFrames) > 0) {
            foreach ($incomingFrames as $f) {
                if (! is_array($f) || ! isset($f['x'], $f['y'], $f['h'])) {
                    continue;
                }
                $recentFrames[] = [
                    'q' => (int) ($f['q'] ?? 0),
                    't' => (int) ($f['t'] ?? 0),
                    'x' => (float) $f['x'],
                    'y' => (float) $f['y'],
                    'h' => (float) $f['h'],
                    'b' => (int) ($f['b'] ?? 0),
                    'l' => substr((string) ($f['l'] ?? ''), 0, 10),
                ];
            }
            if (count($recentFrames) > 45) {
                $recentFrames = array_slice($recentFrames, -45);
            }
        }

        $finishMs = $status === 'finished' && $request->filled('finishMs')
            ? max(1, (int) round((float) $request->input('finishMs')))
            : ($status === 'finished' ? ($prev['finish_ms'] ?? null) : null);

        $nowMs = (int) round(microtime(true) * 1000);

        $payload = [
            'slot_id' => $slotId,
            'label' => $mySlot['label'],
            'color' => $mySlot['color'],
            'user_id' => $user->id,
            'user_name' => $user->name,
            'team_name' => $user->team_name,
            'event' => $event,
            'status' => $status,
            'x' => (float) $request->input('x', $prev['x']),
            'y' => (float) $request->input('y', $prev['y']),
            'heading' => (float) $request->input('heading', $prev['heading']),
            'sensor_bits' => (int) $request->input('sensorBits', 0),
            'led' => substr((string) $request->input('led', ''), 0, 16),
            'run_ms' => max(0, (int) round((float) $request->input('runMs', 0))),
            'finish_ms' => $finishMs,
            'error_reason' => $status === 'error' ? substr((string) $request->input('errorReason', 'Error'), 0, 120) : null,
            'retry_count' => $retryCount,
            'reset_seq' => $resetSeq,
            'recent_frames' => $recentFrames,
            'online' => true,
            'updated_at_ms' => $nowMs,
        ];

        Cache::put($key, $payload, 7200);

        // Only touch MySQL on milestone events (start / error / retry / finish)
        if (in_array($event, ['finish', 'error', 'retry', 'start'], true)) {
            $bestSlot = null;
            $bestMs = PHP_INT_MAX;
            foreach ($meta['slots'] as $s) {
                $st = $s['slot_id'] === $slotId
                    ? $payload
                    : Cache::get($this->slotCacheKey($code, $s['slot_id']));
                if ($st && ($st['status'] ?? '') === 'finished' && ! empty($st['finish_ms']) && (int) $st['finish_ms'] < $bestMs) {
                    $bestMs = (int) $st['finish_ms'];
                    $bestSlot = $s['slot_id'];
                }
            }

            $meta['winner_slot'] = $bestSlot;
            Cache::put($this->metaCacheKey($code), $meta, 7200);

            $updates = ['winner_slot' => $bestSlot];
            $dbState = $payload;
            unset($dbState['recent_frames']);
            if ($slotId === 'red') {
                $updates['red_state_json'] = $dbState;
            } elseif ($slotId === 'blue') {
                $updates['blue_state_json'] = $dbState;
            }
            Battle::where('id', $meta['id'])->update($updates);
        }

        return response()->json([
            'ok' => true,
            'battle_status' => $meta['status'],
            'winner_slot' => $meta['winner_slot'],
            'race_start_seq' => (int) ($meta['race_start_seq'] ?? 0),
            'race_go_at_ms' => $meta['race_go_at_ms'],
            'match_reset_seq' => (int) ($meta['match_reset_seq'] ?? 0),
            'server_time_ms' => $nowMs,
        ]);
    }

    /**
     * Hot-path Panitia Live Polling (ZERO MySQL queries!).
     */
    public function liveState(string $code): JsonResponse
    {
        $meta = $this->getMetaByCode($code);
        if (! $meta) {
            return response()->json(['ok' => false, 'message' => 'Battle tidak ditemukan.'], 404);
        }

        $nowMs = (int) round(microtime(true) * 1000);
        $slotsLive = [];

        foreach ($meta['slots'] as $slot) {
            $cached = Cache::get($this->slotCacheKey($code, $slot['slot_id']));
            if (! $cached) {
                $cached = $this->defaultSlotLiveState($slot);
            }
            $ageMs = isset($cached['updated_at_ms']) ? max(0, $nowMs - (int) $cached['updated_at_ms']) : 999999;
            $cached['online'] = ! empty($slot['user_id']) && $ageMs < 5000;
            $cached['user_id'] = $slot['user_id'];
            $cached['user_name'] = $slot['user_name'];
            $cached['team_name'] = $slot['team_name'];
            $cached['label'] = $slot['label'];
            $cached['color'] = $slot['color'];
            $slotsLive[] = $cached;
        }

        return response()->json([
            'code' => $meta['code'],
            'title' => $meta['title'],
            'status' => $meta['status'],
            'winner_slot' => $meta['winner_slot'],
            'race_start_seq' => (int) ($meta['race_start_seq'] ?? 0),
            'race_go_at_ms' => $meta['race_go_at_ms'],
            'match_reset_seq' => (int) ($meta['match_reset_seq'] ?? 0),
            'server_time_ms' => $nowMs,
            'slots' => $slotsLive,
        ]);
    }

    private function getMetaByCode(string $code): ?array
    {
        $meta = Cache::get($this->metaCacheKey($code));
        if ($meta) {
            return $meta;
        }
        $battle = Battle::where('code', $code)->first();
        if (! $battle) {
            return null;
        }

        return $this->ensureMetaCached($battle);
    }

    private function ensureMetaCached(Battle $battle): array
    {
        $existing = Cache::get($this->metaCacheKey($battle->code));
        if ($existing) {
            return $existing;
        }

        return $this->syncMetaCache($battle, [
            'race_start_seq' => $battle->status === 'active' ? 1 : 0,
            'race_go_at_ms' => null,
            'match_reset_seq' => 0,
        ]);
    }

    private function syncMetaCache(Battle $battle, array $extra = []): array
    {
        $meta = [
            'id' => $battle->id,
            'code' => $battle->code,
            'title' => $battle->title,
            'status' => $battle->status,
            'winner_slot' => $battle->winner_slot,
            'slots' => $battle->slots_json ?? [],
            'race_start_seq' => (int) ($extra['race_start_seq'] ?? 0),
            'race_go_at_ms' => $extra['race_go_at_ms'] ?? null,
            'match_reset_seq' => (int) ($extra['match_reset_seq'] ?? 0),
        ];
        Cache::put($this->metaCacheKey($battle->code), $meta, 7200);

        return $meta;
    }

    private function buildSlotsPayload(Track $track, array $slotUsers): array
    {
        $cfg = $track->config_json ?? [];
        $trackStarts = $cfg['starts'] ?? [];
        if (empty($trackStarts)) {
            $defStart = $cfg['start'] ?? ['x' => 300, 'y' => 300, 'heading' => 0];
            $trackStarts = [
                ['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48', 'start' => $defStart],
            ];
        }

        $userIds = array_values(array_filter(array_map('intval', $slotUsers)));
        $usersMap = User::whereIn('id', $userIds)->get()->keyBy('id');

        $slots = [];
        foreach ($trackStarts as $st) {
            $sid = (string) ($st['id'] ?? 'red');
            $uid = isset($slotUsers[$sid]) && $slotUsers[$sid] !== '' ? (int) $slotUsers[$sid] : null;
            $u = $uid ? $usersMap->get($uid) : null;
            $slots[] = [
                'slot_id' => $sid,
                'label' => (string) ($st['label'] ?? ucfirst($sid)),
                'color' => (string) ($st['color'] ?? '#e11d48'),
                'user_id' => $u?->id,
                'user_name' => $u?->name,
                'team_name' => $u?->team_name,
                'start' => $st['start'] ?? ['x' => 300, 'y' => 300, 'heading' => 0],
            ];
        }

        return $slots;
    }

    private function initializeLiveCache(Battle $battle, int $resetSeq = 0): void
    {
        foreach ($battle->slots_json ?? [] as $slot) {
            Cache::put(
                $this->slotCacheKey($battle->code, $slot['slot_id']),
                $this->defaultSlotLiveState($slot, $resetSeq),
                7200
            );
        }
    }

    private function defaultSlotLiveState(array $slot, int $resetSeq = 0): array
    {
        $st = $slot['start'] ?? ['x' => 0, 'y' => 0, 'heading' => 0];

        return [
            'slot_id' => $slot['slot_id'],
            'label' => $slot['label'],
            'color' => $slot['color'],
            'user_id' => $slot['user_id'] ?? null,
            'user_name' => $slot['user_name'] ?? null,
            'team_name' => $slot['team_name'] ?? null,
            'event' => 'ready',
            'status' => 'ready',
            'x' => (float) ($st['x'] ?? 0),
            'y' => (float) ($st['y'] ?? 0),
            'heading' => (float) ($st['heading'] ?? 0),
            'sensor_bits' => 0,
            'led' => '',
            'run_ms' => 0,
            'finish_ms' => null,
            'error_reason' => null,
            'retry_count' => 0,
            'reset_seq' => $resetSeq,
            'recent_frames' => [],
            'online' => false,
            'updated_at_ms' => 0,
        ];
    }

    private function metaCacheKey(string $code): string
    {
        return "battle_meta:{$code}";
    }

    private function slotCacheKey(string $code, string $slotId): string
    {
        return "battle_live:{$code}:{$slotId}";
    }
}
