<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuditPack extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'manifest' => 'array',
        'contents' => 'array',
        'period_start' => 'date',
        'period_end' => 'date',
        'variance' => 'decimal:2',
        'recovered' => 'decimal:2',
        'expires_at' => 'datetime',
        'signed_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }

    public function generator(): BelongsTo { return $this->belongsTo(User::class,'generated_by'); }

    public function signer(): BelongsTo { return $this->belongsTo(User::class,'signed_by'); }
}
