<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use BelongsToOrganization, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'raw' => 'array',
        'targeting' => 'array',
        'city_ids' => 'array',
        'days_of_week' => 'array',
        'timeslots' => 'array',
        'negative_keywords' => 'array',
        'infinite' => 'boolean',
        'budget' => 'decimal:2',
        'spend' => 'decimal:2',
        'sales' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'last_synced_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }

    public function platformConnection(): BelongsTo { return $this->belongsTo(PlatformConnection::class); }

    public function targets(): HasMany { return $this->hasMany(CampaignTarget::class); }

    public function dailyMetrics(): HasMany { return $this->hasMany(CampaignDailyMetric::class); }

    public function isActive(): bool { return $this->status === 'ACTIVE'; }

    public function roas(): float
    {
        return $this->spend > 0 ? round((float) $this->sales / (float) $this->spend, 2) : 0.0;
    }
}
