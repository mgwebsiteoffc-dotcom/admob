<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UsageRecord extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'meta' => 'array',
        'period_date' => 'date',
        'quantity' => 'integer',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
