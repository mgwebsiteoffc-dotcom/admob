<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    protected $guarded = ['id'];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function auditable(): MorphTo { return $this->morphTo(); }
    protected $casts = ['request_payload' => 'array', 'response_summary' => 'array'];

    public static function record(string $action, array $attributes = []): self
    {
        $user = auth()->user();
        $org = app()->bound('currentOrganization') ? app('currentOrganization') : null;

        return static::create(array_merge([
            'organization_id' => $org?->id,
            'user_id' => $user?->id,
            'actor_type' => $attributes['actor_type'] ?? ($user?->is_superadmin ? 'superadmin' : ($user ? 'user' : 'system')),
            'actor_name' => $attributes['actor_name'] ?? $user?->name,
            'action' => $action,
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) request()?->userAgent(), 0, 240),
        ], $attributes));
    }
}
