<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReconException extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'evidence' => 'array',
        'amount' => 'decimal:2',
        'detected_on' => 'date',
        'due_on' => 'date',
        'resolved_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }

    public function settlement(): BelongsTo { return $this->belongsTo(Settlement::class); }

    public function line(): BelongsTo { return $this->belongsTo(SettlementLine::class,'settlement_line_id'); }

    public function claim(): BelongsTo { return $this->belongsTo(Claim::class); }

    public function assignee(): BelongsTo { return $this->belongsTo(User::class,'assigned_to'); }

    public function isOpen(): bool { return in_array($this->status, ['open', 'investigating'], true); }
}
