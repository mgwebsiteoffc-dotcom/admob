<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Collection extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'filters' => 'array',
        'product_ids' => 'array',
        'critical_product_ids' => 'array',
        'manual_boost_product_ids' => 'array',
        'product_count' => 'integer',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }
}
