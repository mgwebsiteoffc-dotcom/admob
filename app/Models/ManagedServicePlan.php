<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ManagedServicePlan extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'platforms_limit' => 'integer',
        'orders_limit' => 'integer',
        'monthly_fee' => 'integer',
        'recovery_fee_pct' => 'decimal:2',
        'started_on' => 'date',
        'renews_on' => 'date',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
