<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    protected $fillable = ['make_id', 'model_id', 'year', 'engine', 'body_type'];

    protected function casts(): array
    {
        return ['year' => 'integer'];
    }

    public function make(): BelongsTo
    {
        return $this->belongsTo(VehicleMake::class, 'make_id');
    }

    public function model(): BelongsTo
    {
        return $this->belongsTo(VehicleModel::class, 'model_id');
    }

    public function vinEntries(): HasMany
    {
        return $this->hasMany(VinEntry::class);
    }

    /** Parts compatible with this vehicle. */
    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(Part::class, 'part_compatibilities');
    }

    public function label(): string
    {
        return trim("{$this->make?->name} {$this->model?->name} {$this->year} {$this->engine}");
    }
}
