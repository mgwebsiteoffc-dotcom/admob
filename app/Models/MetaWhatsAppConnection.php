<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToOrganization;

class MetaWhatsAppConnection extends Model
{
    use BelongsToOrganization;

    protected $table = 'meta_whatsapp_connections';
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'recipient_user_ids' => 'array',
            'is_enabled' => 'boolean',
            'last_report_date' => 'date:Y-m-d',
        ];
    }
}
