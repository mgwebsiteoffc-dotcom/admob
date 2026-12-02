<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Claim extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'evidence_checklist' => 'array',
        'amount' => 'decimal:2',
        'amount_claimed' => 'decimal:2',
        'recovered_amount' => 'decimal:2',
        'recovery_fee_pct' => 'decimal:2',
        'filed_on' => 'date',
        'next_follow_up_on' => 'date',
        'recovered_at' => 'datetime',
        'days_to_recover' => 'integer',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }

    public function exception(): BelongsTo { return $this->belongsTo(ReconException::class,'recon_exception_id'); }

    public function events(): HasMany { return $this->hasMany(ClaimEvent::class); }

    public const STAGES = ['raised', 'evidence_ready', 'submitted', 'under_review', 'approved', 'recovered', 'rejected'];

    public function isRecovered(): bool { return $this->status === 'recovered'; }
}
