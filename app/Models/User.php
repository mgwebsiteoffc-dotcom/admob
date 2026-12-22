<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use BelongsToOrganization, HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token', 'invitation_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'invited_at' => 'datetime',
            'accepted_at' => 'datetime',
            'tour_completed_version' => 'integer',
            'tour_completed_at' => 'datetime',
            'password' => 'hashed',
            'is_superadmin' => 'boolean',
            'is_active' => 'boolean',
            'product_scopes' => 'array',
            'workspace_scopes' => 'array',
        ];
    }

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function isSuperAdmin(): bool { return (bool) $this->is_superadmin; }

    public function isOwner(): bool { return $this->role === 'owner' || $this->isSuperAdmin(); }

    public function canAccessProduct(string $product): bool
    {
        if ($this->isSuperAdmin()) return true;
        if (! $this->organization) return false;
        if (! $this->organization->hasProduct($product)) return false;
        if (empty($this->product_scopes)) return true;
        return in_array($product, $this->product_scopes, true);
    }

    public function canAccessWorkspace(int $workspaceId): bool
    {
        if ($this->isSuperAdmin() || $this->isOwner()) return true;
        if (empty($this->workspace_scopes)) return true;
        return in_array($workspaceId, $this->workspace_scopes, true);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));
        $first = strtoupper(substr($parts[0] ?? 'U', 0, 1));
        $last = strtoupper(substr($parts[1] ?? '', 0, 1));
        return $first.$last;
    }
}
