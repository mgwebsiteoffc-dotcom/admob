<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignDailyMetric extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'date_ist' => 'date',
        'ctr' => 'decimal:4',
        'direct_sales' => 'decimal:2',
        'indirect_sales' => 'decimal:2',
        'total_sales' => 'decimal:2',
        'budget_consumed' => 'decimal:2',
        'direct_roas' => 'decimal:2',
        'indirect_roas' => 'decimal:2',
        'total_roas' => 'decimal:2',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
}
