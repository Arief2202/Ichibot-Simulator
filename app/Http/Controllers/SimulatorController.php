<?php

namespace App\Http\Controllers;

use App\Models\Battle;
use App\Models\Track;
use App\Models\TrackLeaderboard;
use App\Models\UserSimulatorState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class SimulatorController extends Controller
{
    public function selectTrack(Request $request): View
    {
        $tracks = collect();
        $myBattles = collect();
        try {
            if (Schema::hasTable('tracks')) {
                $tracks = Track::visible()->get();
            }
            if ($request->user() && Schema::hasTable('battles')) {
                $uid = $request->user()->id;
                $myBattles = Battle::with('track')
                    ->whereIn('status', ['waiting', 'active'])
                    ->latest('id')
                    ->get()
                    ->map(function (Battle $b) use ($uid) {
                        $slot = $b->slotForUser($uid);
                        return $slot ? ['battle' => $b, 'slot' => $slot] : null;
                    })
                    ->filter()
                    ->values();
            }
        } catch (Throwable $e) {
            $tracks = collect();
            $myBattles = collect();
        }

        return view('simulator.maps', [
            'tracks' => $tracks,
            'myBattles' => $myBattles,
        ]);
    }

    public function play(string $slug): View|RedirectResponse
    {
        $trackModel = null;
        try {
            if (Schema::hasTable('tracks')) {
                $trackModel = Track::visible()->where('slug', $slug)->first();
                if (! $trackModel) {
                    return redirect()->route('simulator.maps')
                        ->with('error', 'Lintasan tidak ditemukan atau sedang disembunyikan.');
                }
            }
        } catch (Throwable $e) {
            $trackModel = null;
        }

        return view('simulator.index', [
            'trackSlug' => $trackModel?->slug ?? $slug,
            'trackName' => $trackModel?->name ?? strtoupper($slug),
        ]);
    }

    public function tracks(): JsonResponse
    {
        try {
            if (Schema::hasTable('tracks')) {
                $tracks = Track::visible()->get();
                if ($tracks->isNotEmpty()) {
                    return response()->json([
                        'source' => 'database',
                        'tracks' => $tracks,
                    ]);
                }
            }
        } catch (Throwable $e) {
            return response()->json([
                'source' => 'fallback',
                'tracks' => [],
                'notice' => 'Database belum terhubung atau belum dimigrasi; menggunakan lintasan bawaan.',
            ]);
        }

        return response()->json([
            'source' => 'fallback',
            'tracks' => [],
        ]);
    }

    public function getState(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['authenticated' => false, 'state' => null]);
        }

        $record = UserSimulatorState::where('user_id', $user->id)->first();
        if (! $record) {
            return response()->json([
                'authenticated' => true,
                'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role],
                'state' => null,
            ]);
        }

        return response()->json([
            'authenticated' => true,
            'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role],
            'state' => json_decode($record->state_json, true),
            'updated_at' => $record->updated_at?->toIso8601String(),
        ]);
    }

    public function saveState(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated'], 401);
        }

        $state = $request->input('state');
        if (! is_array($state)) {
            return response()->json(['ok' => false, 'message' => 'Format state tidak valid'], 422);
        }

        $json = json_encode($state, JSON_UNESCAPED_UNICODE);
        if ($json === false || strlen($json) > 2_000_000) {
            return response()->json(['ok' => false, 'message' => 'Ukuran state terlalu besar'], 422);
        }

        $record = UserSimulatorState::updateOrCreate(
            ['user_id' => $user->id],
            [
                'active_track_slug' => isset($state['trackId']) ? substr((string) $state['trackId'], 0, 64) : null,
                'active_plan' => max(0, min(8, (int) ($state['activePlan'] ?? 0))),
                'state_json' => $json,
            ]
        );

        return response()->json([
            'ok' => true,
            'updated_at' => $record->updated_at?->toIso8601String(),
        ]);
    }

    public function leaderboard(Request $request, string $slug): JsonResponse
    {
        $track = Track::where('slug', $slug)->first();
        if (! $track || ! Schema::hasTable('track_leaderboards')) {
            return response()->json([
                'track_slug' => $slug,
                'available' => false,
                'unavailable_message' => 'leaderboard belom tersedia, hubungi admin',
                'authenticated' => (bool) $request->user(),
                'total_entries' => 0,
                'limit' => 5,
                'top' => [],
                'my_entry' => null,
            ]);
        }

        $startId = $request->query('start_id');
        $startId = is_string($startId) && $startId !== '' ? $startId : null;

        if (! $track->hasLeaderboardConfig($startId)) {
            return response()->json([
                'track_slug' => $track->slug,
                'track_name' => $track->name,
                'available' => false,
                'unavailable_message' => 'leaderboard belom tersedia, hubungi admin',
                'authenticated' => (bool) $request->user(),
                'total_entries' => 0,
                'limit' => 5,
                'top' => [],
                'my_entry' => null,
            ]);
        }

        return response()->json($this->buildLeaderboardPayload($track, $request->user()?->id));
    }

    public function submitLeaderboard(Request $request, string $slug): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['ok' => false, 'message' => 'Login terlebih dahulu untuk masuk leaderboard.'], 401);
        }

        $track = Track::where('slug', $slug)->first();
        if (! $track) {
            return response()->json(['ok' => false, 'message' => 'Lintasan tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'time_ms' => ['required', 'integer', 'min:300', 'max:600000'],
            'start_id' => ['nullable', 'string', 'max:32'],
            'plan_no' => ['nullable', 'integer', 'min:1', 'max:9'],
        ]);

        if (! $track->hasLeaderboardConfig($validated['start_id'] ?? null)) {
            return response()->json([
                'ok' => false,
                'available' => false,
                'message' => 'leaderboard belom tersedia, hubungi admin',
            ], 422);
        }

        $newTimeMs = (int) $validated['time_ms'];
        $existing = TrackLeaderboard::where('track_id', $track->id)
            ->where('user_id', $user->id)
            ->first();

        $previousBestMs = $existing?->best_time_ms;
        $improved = false;

        if (! $existing || $newTimeMs < $existing->best_time_ms) {
            $improved = true;
            TrackLeaderboard::updateOrCreate(
                ['track_id' => $track->id, 'user_id' => $user->id],
                [
                    'best_time_ms' => $newTimeMs,
                    'start_id' => $validated['start_id'] ?? null,
                    'plan_no' => isset($validated['plan_no']) ? (int) $validated['plan_no'] : null,
                    'achieved_at' => now(),
                ]
            );
        }

        $payload = $this->buildLeaderboardPayload($track, $user->id);

        return response()->json([
            'ok' => true,
            'improved' => $improved,
            'previous_best_ms' => $previousBestMs,
            'best_time_ms' => $payload['my_entry']['best_time_ms'] ?? $newTimeMs,
            'rank' => $payload['my_entry']['rank'] ?? null,
            'leaderboard' => $payload,
        ]);
    }

    private function buildLeaderboardPayload(Track $track, ?int $userId): array
    {
        $limit = 5;
        $topRows = TrackLeaderboard::with('user:id,name,username,team_name')
            ->where('track_id', $track->id)
            ->orderBy('best_time_ms')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $top = [];
        foreach ($topRows as $idx => $row) {
            $top[] = [
                'rank' => $idx + 1,
                'user_id' => $row->user_id,
                'name' => $row->user?->name ?? 'Peserta',
                'team_name' => $row->user?->team_name,
                'best_time_ms' => (int) $row->best_time_ms,
                'start_id' => $row->start_id,
                'plan_no' => $row->plan_no,
                'is_me' => $userId !== null && (int) $row->user_id === $userId,
            ];
        }

        $totalEntries = TrackLeaderboard::where('track_id', $track->id)->count();
        $myEntry = null;

        if ($userId !== null) {
            $mine = TrackLeaderboard::with('user:id,name,username,team_name')
                ->where('track_id', $track->id)
                ->where('user_id', $userId)
                ->first();

            if ($mine) {
                $betterCount = TrackLeaderboard::where('track_id', $track->id)
                    ->where(function ($q) use ($mine) {
                        $q->where('best_time_ms', '<', $mine->best_time_ms)
                            ->orWhere(function ($q2) use ($mine) {
                                $q2->where('best_time_ms', $mine->best_time_ms)
                                    ->where('id', '<', $mine->id);
                            });
                    })
                    ->count();

                $myEntry = [
                    'rank' => $betterCount + 1,
                    'user_id' => $mine->user_id,
                    'name' => $mine->user?->name ?? 'Anda',
                    'team_name' => $mine->user?->team_name,
                    'best_time_ms' => (int) $mine->best_time_ms,
                    'start_id' => $mine->start_id,
                    'plan_no' => $mine->plan_no,
                    'is_me' => true,
                ];
            }
        }

        return [
            'track_slug' => $track->slug,
            'track_name' => $track->name,
            'available' => true,
            'authenticated' => $userId !== null,
            'total_entries' => $totalEntries,
            'limit' => $limit,
            'top' => $top,
            'my_entry' => $myEntry,
        ];
    }
}
