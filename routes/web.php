<?php

use App\Http\Controllers\Admin\MikrotikRuleController as AdminMikrotikRuleController;
use App\Http\Controllers\Admin\TrackController as AdminTrackController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BattleController;
use App\Http\Controllers\HotspotAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SimulatorController;
use Illuminate\Support\Facades\Route;

// Authentication (Landing / Login Page at /)
Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// MikroTik Hotspot Captive Portal Login (Tanpa RADIUS) & Splash Screen
Route::get('/hotspot/login', [HotspotAuthController::class, 'showLogin'])->name('hotspot.login');
Route::post('/hotspot/login', [HotspotAuthController::class, 'login'])->name('hotspot.login.submit');
Route::middleware('auth')->group(function () {
    Route::get('/hotspot/success', [HotspotAuthController::class, 'success'])->name('hotspot.success');
    Route::post('/hotspot/logout', [HotspotAuthController::class, 'logout'])->name('hotspot.logout');
});

// Public / Simulator Maps & Play
Route::get('/maps', [SimulatorController::class, 'selectTrack'])->name('simulator.maps');
Route::get('/play/{slug}', [SimulatorController::class, 'play'])->name('simulator.play');
Route::redirect('/simulator', '/maps');

// Simulator JSON APIs
Route::get('/api/tracks', [SimulatorController::class, 'tracks'])->name('api.tracks');
Route::get('/api/tracks/{slug}/leaderboard', [SimulatorController::class, 'leaderboard'])->name('api.tracks.leaderboard');
Route::post('/api/tracks/{slug}/leaderboard', [SimulatorController::class, 'submitLeaderboard'])
    ->middleware('auth')
    ->name('api.tracks.leaderboard.submit');
Route::get('/api/simulator/state', [SimulatorController::class, 'getState'])->name('api.simulator.state.get');
Route::post('/api/simulator/state', [SimulatorController::class, 'saveState'])->name('api.simulator.state.save');

// Battle Real-Time APIs, Peserta Arena & Edit Profil
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/battle/{battle:code}', [BattleController::class, 'play'])->name('battle.play');
    Route::post('/api/battles/{code}/telemetry', [BattleController::class, 'pushTelemetry'])->name('api.battles.telemetry');
    Route::get('/api/battles/{code}/live', [BattleController::class, 'liveState'])->name('api.battles.live');
});

// Panitia & Superadmin Battle Control Center
Route::prefix('panitia')
    ->name('panitia.')
    ->middleware(['auth', 'role:superadmin,panitia'])
    ->group(function () {
        Route::get('/battles', [BattleController::class, 'index'])->name('battles.index');
        Route::post('/battles', [BattleController::class, 'store'])->name('battles.store');
        Route::get('/battles/{battle:code}', [BattleController::class, 'arena'])->name('battles.arena');
        Route::post('/battles/{battle:code}/start', [BattleController::class, 'startRace'])->name('battles.start');
        Route::post('/battles/{battle:code}/sync-result', [BattleController::class, 'syncResult'])->name('battles.sync_result');
        Route::patch('/battles/{battle:code}/slots', [BattleController::class, 'updateSlots'])->name('battles.slots');
        Route::post('/battles/{battle:code}/reset', [BattleController::class, 'resetMatch'])->name('battles.reset');
        Route::post('/battles/{battle:code}/close', [BattleController::class, 'closeMatch'])->name('battles.close');
        Route::delete('/battles/{battle:code}', [BattleController::class, 'destroy'])->name('battles.destroy');
    });

// Panel Management (Superadmin, Panitia, Admin)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:superadmin,panitia,admin'])
    ->group(function () {
        Route::get('/', function (\Illuminate\Http\Request $request) {
            return redirect()->route($request->user()->defaultHomeRoute());
        });

        // CRUD Lintasan + Toggle Show/Hidden (Superadmin & Panitia)
        Route::middleware('role:superadmin,panitia')->group(function () {
            Route::get('/tracks', [AdminTrackController::class, 'index'])->name('tracks.index');
            Route::get('/tracks/create', [AdminTrackController::class, 'create'])->name('tracks.create');
            Route::post('/tracks', [AdminTrackController::class, 'store'])->name('tracks.store');
            Route::get('/tracks/{track}/edit', [AdminTrackController::class, 'edit'])->name('tracks.edit');
            Route::put('/tracks/{track}', [AdminTrackController::class, 'update'])->name('tracks.update');
            Route::patch('/tracks/{track}/toggle', [AdminTrackController::class, 'toggle'])->name('tracks.toggle');
            Route::delete('/tracks/{track}', [AdminTrackController::class, 'destroy'])->name('tracks.destroy');
        });

        // CRUD Users (Superadmin & Admin)
        Route::middleware('role:superadmin,admin')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [AdminUserController::class, 'create'])->name('users.create');
            Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        });

        // MikroTik Hotspot Rules & Setup Guide (Superadmin Only)
        Route::middleware('role:superadmin')->group(function () {
            Route::get('/mikrotik-rules', [AdminMikrotikRuleController::class, 'index'])->name('mikrotik-rules.index');
            Route::get('/mikrotik-rules/setup', [AdminMikrotikRuleController::class, 'setup'])->name('mikrotik-rules.setup');
            Route::get('/mikrotik-rules/download-login-html', [AdminMikrotikRuleController::class, 'downloadLoginHtml'])->name('mikrotik-rules.download-login-html');
            Route::post('/mikrotik-rules/test-connection', [AdminMikrotikRuleController::class, 'testConnection'])->name('mikrotik-rules.test-connection');
            Route::get('/mikrotik-rules/create', [AdminMikrotikRuleController::class, 'create'])->name('mikrotik-rules.create');
            Route::post('/mikrotik-rules', [AdminMikrotikRuleController::class, 'store'])->name('mikrotik-rules.store');
            Route::get('/mikrotik-rules/{mikrotikRule}/edit', [AdminMikrotikRuleController::class, 'edit'])->name('mikrotik-rules.edit');
            Route::put('/mikrotik-rules/{mikrotikRule}', [AdminMikrotikRuleController::class, 'update'])->name('mikrotik-rules.update');
            Route::post('/mikrotik-rules/{mikrotikRule}/sync', [AdminMikrotikRuleController::class, 'syncUser'])->name('mikrotik-rules.sync');
            Route::delete('/mikrotik-rules/{mikrotikRule}', [AdminMikrotikRuleController::class, 'destroy'])->name('mikrotik-rules.destroy');
        });
    });
