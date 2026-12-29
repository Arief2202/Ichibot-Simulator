<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikRule extends Model
{
    public const DEFAULT_RATE_LIMIT = '5M/5M';

    public const DEFAULT_MAX_DEVICES = 1;

    protected $fillable = [
        'user_id',
        'is_default',
        'name',
        'is_unlimited_speed',
        'rate_limit',
        'is_unlimited_devices',
        'max_devices',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_unlimited_speed' => 'boolean',
            'is_unlimited_devices' => 'boolean',
            'max_devices' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Ambil rule default global dari tabel mikrotik_rules,
     * atau fallback in-memory (5M/5M, max 1 device) jika baris default belum ada.
     */
    public static function defaultRule(): self
    {
        $row = static::query()
            ->where('is_default', true)
            ->whereNull('user_id')
            ->first();

        if ($row) {
            return $row;
        }

        return new self([
            'user_id' => null,
            'is_default' => true,
            'name' => 'Default WiFi',
            'is_unlimited_speed' => false,
            'rate_limit' => self::DEFAULT_RATE_LIMIT,
            'is_unlimited_devices' => false,
            'max_devices' => self::DEFAULT_MAX_DEVICES,
            'is_active' => true,
        ]);
    }

    /**
     * Tentukan rule efektif untuk user tertentu:
     * - Jika user terdaftar di mikrotik_rules dan aktif -> pakai rule khusus user tsb.
     * - Jika tidak -> pakai default rule (5 Mbps, max 1 device).
     */
    public static function resolveForUser(User $user): self
    {
        $custom = static::query()
            ->where('user_id', $user->id)
            ->where('is_default', false)
            ->where('is_active', true)
            ->first();

        return $custom ?? static::defaultRule();
    }

    /**
     * Nilai rate-limit untuk RouterOS (/ip/hotspot/user/profile).
     * String kosong berarti unlimited di RouterOS.
     */
    public function effectiveRateLimit(): string
    {
        if ($this->is_unlimited_speed) {
            return '';
        }

        $rate = trim((string) $this->rate_limit);

        return $rate !== '' ? $rate : self::DEFAULT_RATE_LIMIT;
    }

    /**
     * Nilai shared-users untuk RouterOS (/ip/hotspot/user/profile).
     */
    public function effectiveSharedUsers(): string
    {
        if ($this->is_unlimited_devices) {
            return 'unlimited';
        }

        return (string) max(1, (int) $this->max_devices);
    }

    /**
     * Nama profil Hotspot deterministik yang dibuat otomatis di MikroTik.
     */
    public function mikrotikProfileName(): string
    {
        $prefix = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) config('mikrotik.profile_prefix', 'ichibot-')) ?: 'ichibot-';
        $speedPart = $this->is_unlimited_speed
            ? 'unlim'
            : strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $this->effectiveRateLimit()));
        $speedPart = trim($speedPart, '-') ?: '5m-5m';

        $devPart = $this->is_unlimited_devices
            ? 'dunlim'
            : 'd'.max(1, (int) $this->max_devices);

        return "{$prefix}{$speedPart}-{$devPart}";
    }

    public function speedLabel(): string
    {
        if ($this->is_unlimited_speed) {
            return 'Unlimited';
        }

        return $this->effectiveRateLimit();
    }

    public function deviceLabel(): string
    {
        if ($this->is_unlimited_devices) {
            return 'Unlimited';
        }

        $max = max(1, (int) $this->max_devices);

        return "{$max} Perangkat";
    }
}
