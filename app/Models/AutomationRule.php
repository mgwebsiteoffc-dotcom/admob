<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationRule extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'guardrails' => 'array',
        'conditions' => 'array',
        'actions' => 'array',
        'scope' => 'array',
        'is_enabled' => 'boolean',
        'run_count' => 'integer',
        'next_run_at' => 'datetime',
        'last_run_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }

    public function creator(): BelongsTo { return $this->belongsTo(User::class,'created_by'); }

    public function runs(): HasMany { return $this->hasMany(AutomationRun::class); }

    public function isDue(): bool
    {
        return $this->is_enabled && $this->next_run_at && $this->next_run_at->isPast();
    }

    /**
     * Evaluate this rule now against live campaign data.
     */
    public function run(\App\Services\Automation\AutomationEngine $engine = null): AutomationRun
    {
        return ($engine ?? new \App\Services\Automation\AutomationEngine())->evaluate($this);
    }
}
