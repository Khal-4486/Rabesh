<?php

namespace App\Models;

use App\Enums\PartCondition;
use App\Enums\PartStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Part extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id', 'category_id', 'title', 'slug', 'description', 'condition',
        'oem_number', 'brand', 'price', 'currency', 'stock', 'status', 'city',
        'latitude', 'longitude', 'views_count', 'rejected_reason', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'condition' => PartCondition::class,
            'status' => PartStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'approved_at' => 'datetime',
        ];
    }

    // --- Relationships ---
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merchant_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PartImage::class);
    }

    public function primaryImage(): HasMany
    {
        return $this->images()->where('is_primary', true);
    }

    public function compatibleVehicles(): BelongsToMany
    {
        return $this->belongsToMany(Vehicle::class, 'part_compatibilities');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    // --- Scopes ---
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', PartStatus::Active->value);
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', PartStatus::Pending->value);
    }

    public function isPurchasable(): bool
    {
        return $this->status === PartStatus::Active && $this->stock > 0;
    }
}
