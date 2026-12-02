<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'line_items' => 'array',
        'subtotal' => 'integer',
        'tax' => 'integer',
        'total' => 'integer',
        'period_start' => 'date',
        'period_end' => 'date',
        'due_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function subscription(): BelongsTo { return $this->belongsTo(Subscription::class); }

    public function isPaid(): bool { return $this->status === 'paid'; }
    public function isOverdue(): bool { return $this->status === 'open' && $this->due_at && $this->due_at->isPast(); }
}
