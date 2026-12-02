<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class PlatformConnection extends Model
{
    use BelongsToOrganization;

    protected $guarded = ['id'];
    protected $hidden = ['api_key_encrypted', 'credentials'];
    protected $casts = [
        'credentials' => 'array',
        'settings' => 'array',
        'last_synced_at' => 'datetime',
        'last_error_at' => 'datetime',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function workspace(): BelongsTo { return $this->belongsTo(Workspace::class); }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function campaigns(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(Campaign::class); }

    public function setApiKey(?string $key): void
    {
        $this->api_key_encrypted = $key ? Crypt::encryptString($key) : null;
        $this->api_key_last4 = $key ? substr($key, -4) : null;
    }

    public function apiKey(): ?string
    {
        return $this->api_key_encrypted ? Crypt::decryptString($this->api_key_encrypted) : null;
    }

    public function isConnected(): bool { return $this->status === 'connected'; }
    public function isBlinkit(): bool { return $this->platform === 'blinkit'; }

    public function markSynced(): void
    {
        $this->forceFill(['last_synced_at' => now(), 'status' => 'connected', 'last_error' => null])->saveQuietly();
    }

    public function markError(string $message): void
    {
        $this->forceFill(['last_error_at' => now(), 'last_error' => substr($message, 0, 240), 'status' => 'error'])->saveQuietly();
    }
}
