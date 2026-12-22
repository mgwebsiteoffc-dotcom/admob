<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class WhatsAppAutomationRun extends Model
{
    use BelongsToOrganization;
    protected $table = 'whatsapp_automation_runs';
    protected $guarded = ['id'];
    protected $casts = ['completed_at' => 'datetime'];
}
