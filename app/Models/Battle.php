<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Battle extends Model
{
    protected $fillable = [
        'code',
        'title',
        'track_id',
        'red_user_id',
        'blue_user_id',
        'slots_json',
        'status',
        'winner_slot',
        'red_state_json',
        'blue_state_json',
        'created_by',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'slots_json' => 'array',
            'red_state_json' => 'array',
            'blue_state_json' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function track()
    {
        return $this->belongsTo(Track::class);
    }

    public function redUser()
    {
        return $this->belongsTo(User::class, 'red_user_id');
    }

    public function blueUser()
    {
        return $this->belongsTo(User::class, 'blue_user_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Find which start slot id (e.g. 'red', 'blue', 'yellow', 'green') belongs to a given user ID.
     */
    public function slotForUser(int $userId): ?array
    {
        foreach ($this->slots_json ?? [] as $slot) {
            if ((int) ($slot['user_id'] ?? 0) === $userId) {
                return $slot;
            }
        }
        return null;
    }
}
