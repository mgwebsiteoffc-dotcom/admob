<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImpersonationSession extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function superadmin(): BelongsTo { return $this->belongsTo(User::class,'superadmin_user_id'); }

    public function targetUser(): BelongsTo { return $this->belongsTo(User::class,'target_user_id'); }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
}
