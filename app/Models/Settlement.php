<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'waterfall' => 'array',
        'meta' => 'array',
        'period_start' => 'date',
        'period_end' => 'date',
        'period_from' => 'date',
        'period_to' => 'date',
        'due_date' => 'date',
        'expected_amount' => 'decimal:2',
        'actual_amount' => 'decimal:2',
        'gross_sales' => 'decimal:2',
        'expected_net' => 'decimal:2',
        'received_amount' => 'decimal:2',
        'variance' => 'decimal:2',
        'match_rate' => 'decimal:2',
        'line_count' => 'integer',
        'matched_count' => 'integer',
        'exception_count' => 'integer',
        'orders_count' => 'integer',
        'reconciled_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }

    public function importer(): BelongsTo { return $this->belongsTo(User::class,'imported_by'); }

    public function assignee(): BelongsTo { return $this->belongsTo(User::class,'assigned_to'); }

    public function lines(): HasMany { return $this->hasMany(SettlementLine::class); }

    public function exceptions(): HasMany { return $this->hasMany(ReconException::class); }

    public function isReconciled(): bool { return $this->status === 'reconciled'; }
}
