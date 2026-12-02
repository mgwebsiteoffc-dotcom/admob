<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'call_requested' => 'boolean',
        'preferred_call_date' => 'date',
        'selling_platforms' => 'array',
    ];

    public function isNew(): bool { return $this->status === 'new'; }
}
