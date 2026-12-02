<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeatureFlag extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'rollout' => 'array',
        'is_enabled' => 'boolean',
    ];

    public static function enabled(string $key): bool
    {
        return (bool) static::query()->where('key', $key)->value('is_enabled');
    }
}
