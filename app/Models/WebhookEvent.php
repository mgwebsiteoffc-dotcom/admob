<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebhookEvent extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'processed_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function markProcessed(): void
    {
        $this->forceFill(['status' => 'processed', 'processed_at' => now()])->saveQuietly();
    }

    public function markFailed(string $error): void
    {
        $this->forceFill(['status' => 'failed', 'error' => substr($error, 0, 2000), 'processed_at' => now()])->saveQuietly();
    }
}
