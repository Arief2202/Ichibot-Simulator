<?php

namespace App\Http\Controllers;

use App\Models\Battle;
use App\Models\Track;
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
}
