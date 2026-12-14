<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackLeaderboard extends Model
{
    protected $fillable = [
        'track_id',
        'user_id',
        'best_time_ms',
        'start_id',
        'plan_no',
        'achieved_at',
    ];

    protected function casts(): array
    {
        return [
            'best_time_ms' => 'integer',
            'plan_no' => 'integer',
            'achieved_at' => 'datetime',
        ];
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
