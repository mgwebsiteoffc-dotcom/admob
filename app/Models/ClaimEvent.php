<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClaimEvent extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'meta' => 'array',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function claim(): BelongsTo { return $this->belongsTo(Claim::class); }

    public function actor(): BelongsTo { return $this->belongsTo(User::class,'actor_user_id'); }
}
