<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QcomosAiSetting extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'is_enabled' => 'boolean'];
    }
}
