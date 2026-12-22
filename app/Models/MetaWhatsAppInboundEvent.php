<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaWhatsAppInboundEvent extends Model
{
    use BelongsToOrganization;

    protected $table = 'meta_whatsapp_inbound_events';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(MetaWhatsAppConnection::class, 'meta_whatsapp_connection_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
