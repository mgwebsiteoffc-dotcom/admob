<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];

    protected $casts = [
        'last_reply_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function assignee(): BelongsTo { return $this->belongsTo(User::class,'assigned_to'); }

    public function replies(): HasMany { return $this->hasMany(SupportTicketReply::class); }

    public function isOpen(): bool { return in_array($this->status, ['open', 'pending'], true); }
}
