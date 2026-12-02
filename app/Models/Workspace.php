<?php

namespace App\Models;

use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workspace extends Model
{
    use BelongsToOrganization, SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
        'sku_count' => 'integer',
    ];

    public function organization(): BelongsTo { return $this->belongsTo(Organization::class); }

    public function campaigns(): HasMany { return $this->hasMany(Campaign::class); }

    public function platformConnections(): HasMany { return $this->hasMany(PlatformConnection::class); }

    public function products(): HasMany { return $this->hasMany(CatalogProduct::class); }

    public function settlements(): HasMany { return $this->hasMany(Settlement::class); }

    public function members(): HasMany { return $this->hasMany(User::class); }
}
