<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Track extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'track_type',
        'image_path',
        'sdf_path',
        'width_mm',
        'height_mm',
        'line_width_mm',
        'sdf_max_mm',
        'config_json',
        'is_visible',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'config_json' => 'array',
            'is_visible' => 'boolean',
            'width_mm' => 'integer',
            'height_mm' => 'integer',
            'line_width_mm' => 'float',
            'sdf_max_mm' => 'float',
            'sort_order' => 'integer',
        ];
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true)->orderBy('sort_order')->orderBy('id');
    }

    public function battles()
    {
        return $this->hasMany(Battle::class);
    }

    /**
     * Cek apakah lintasan sudah dikonfigurasi posisi Start dan garis Finish.
     * Jika $startId diberikan, pengecekan mengikuti slot start tersebut.
     */
    public function hasLeaderboardConfig(?string $startId = null): bool
    {
        $cfg = is_array($this->config_json) ? $this->config_json : [];

        $hasPoint = static function ($pt): bool {
            return is_array($pt)
                && isset($pt['x'], $pt['y'])
                && is_numeric($pt['x'])
                && is_numeric($pt['y']);
        };

        $hasFinish = static function ($fin) use ($hasPoint): bool {
            return is_array($fin)
                && $hasPoint($fin['a'] ?? null)
                && $hasPoint($fin['b'] ?? null);
        };

        $hasGlobalStart = $hasPoint($cfg['start'] ?? null);
        $hasGlobalFinish = $hasFinish($cfg['finish'] ?? null);
        $starts = is_array($cfg['starts'] ?? null) ? $cfg['starts'] : [];

        if (! empty($starts)) {
            if ($startId !== null && $startId !== '') {
                foreach ($starts as $entry) {
                    if (is_array($entry) && (string) ($entry['id'] ?? '') === $startId) {
                        return $hasPoint($entry['start'] ?? null)
                            && ($hasFinish($entry['finish'] ?? null) || $hasGlobalFinish);
                    }
                }
            }

            foreach ($starts as $entry) {
                if (
                    is_array($entry)
                    && $hasPoint($entry['start'] ?? null)
                    && ($hasFinish($entry['finish'] ?? null) || $hasGlobalFinish)
                ) {
                    return true;
                }
            }

            return false;
        }

        if ($hasGlobalStart && $hasGlobalFinish) {
            return true;
        }

        if ($this->track_type === 'vector') {
            $preset = (string) ($cfg['preset'] ?? $this->slug);
            if (in_array($preset, ['oval', 'warna'], true)) {
                return true;
            }
        }

        return false;
    }
}
