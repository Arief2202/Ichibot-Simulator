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
}
