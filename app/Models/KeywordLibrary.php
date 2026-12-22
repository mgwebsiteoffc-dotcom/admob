<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KeywordLibrary extends Model
{
    use BelongsToOrganization;

    protected $table = 'keyword_library';

    protected $guarded = ['id'];

    protected $casts = [
        'is_targeted' => 'boolean',
        'is_watched' => 'boolean',
        'bid_min' => 'decimal:2',
        'bid_max' => 'decimal:2',
        'suggested_min' => 'decimal:2',
        'suggested_max' => 'decimal:2',
        'min_for_boost' => 'decimal:2',
        'live_exact_cpm' => 'decimal:2',
        'live_smart_cpm' => 'decimal:2',
        'snapshot_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }
}
