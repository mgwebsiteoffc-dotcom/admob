<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaWhatsAppDailyDelivery extends Model
{
    use BelongsToOrganization;

    protected $table = 'meta_whatsapp_daily_deliveries';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['report_date' => 'date:Y-m-d', 'sent_at' => 'datetime'];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(MetaWhatsAppConnection::class, 'meta_whatsapp_connection_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
