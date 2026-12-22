<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreativeAsset extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'meta' => 'array',
        'bytes' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }
}
