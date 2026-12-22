<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class RazorpayGatewaySetting extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['key_secret', 'webhook_secret'];
    protected $casts = ['subscription_plan_ids' => 'array'];

    public function setKeySecretAttribute(?string $value): void
    {
        $this->attributes['key_secret'] = $value ? Crypt::encryptString($value) : null;
    }
    public function getKeySecretAttribute(?string $value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }
    public function setWebhookSecretAttribute(?string $value): void
    {
        $this->attributes['webhook_secret'] = $value ? Crypt::encryptString($value) : null;
    }
    public function getWebhookSecretAttribute(?string $value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }
}
