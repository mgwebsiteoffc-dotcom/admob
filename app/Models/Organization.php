<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Organization extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];
    protected $casts = [
        'settings' => 'array',
        'feature_overrides' => 'array',
        'trial_ends_at' => 'datetime',
        'suspended_at' => 'datetime',
    ];

    public function users(): HasMany { return $this->hasMany(User::class); }
    public function workspaces(): HasMany { return $this->hasMany(Workspace::class); }
    public function subscriptions(): HasMany { return $this->hasMany(Subscription::class); }
    public function platformConnections(): HasMany { return $this->hasMany(PlatformConnection::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()->whereIn('status', ['active', 'trialing'])->latest()->first();
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended' || $this->status === 'cancelled';
    }

    public function isTrialing(): bool
    {
        return $this->status === 'trialing' && $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function plan(): array
    {
        return config('qcomos.plans.'.$this->plan_code, config('qcomos.plans.growth'));
    }

    public function hasProduct(string $product): bool
    {
        $plan = $this->plan();
        if (in_array('all', $plan['features'] ?? [], true)) {
            return true;
        }
        if (in_array($product, $plan['products'] ?? [], true)) {
            return true;
        }
        // Org-level feature overrides granted by superadmin (trials, pilots).
        $overrides = $this->feature_overrides['products'] ?? [];
        return in_array($product, $overrides, true);
    }

    public function hasFeature(string $feature): bool
    {
        $plan = $this->plan();
        if (in_array('all', $plan['features'] ?? [], true)) {
            return true;
        }
        if (in_array($feature, $plan['features'] ?? [], true)) {
            return true;
        }
        return in_array($feature, $this->feature_overrides['features'] ?? [], true);
    }

    public function seatsUsed(): int
    {
        return $this->users()->where('is_active', true)->count();
    }

    public function seatLimitReached(): bool
    {
        return $this->seatsUsed() >= (int) $this->seats_limit;
    }

    public function recalculateMrr(): void
    {
        $plan = $this->plan();
        $this->mrr = (int) ($plan['price'] ?? 0);
        $this->saveQuietly();
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tenant';
        $slug = $base;
        $i = 1;
        while (static::withoutGlobalScopes()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.++$i;
        }
        return $slug;
    }
}
