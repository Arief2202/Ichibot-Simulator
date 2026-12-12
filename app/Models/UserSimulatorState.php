<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSimulatorState extends Model
{
    protected $fillable = [
        'user_id',
        'active_track_slug',
        'active_plan',
        'state_json',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
