<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;

class WhatsAppAutomationWorkflow extends Model
{
    use BelongsToOrganization;
    protected $table = 'whatsapp_automation_workflows';
    protected $guarded = ['id'];
    protected $casts = ['definition' => 'array', 'is_enabled' => 'boolean'];
}
