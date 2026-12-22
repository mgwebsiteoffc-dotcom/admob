<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicketReply extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_internal' => 'boolean',
        'is_staff' => 'boolean',
    ];

    public function ticket(): BelongsTo { return $this->belongsTo(SupportTicket::class,'support_ticket_id'); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
