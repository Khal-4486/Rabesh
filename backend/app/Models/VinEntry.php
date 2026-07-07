<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A row of the localized, manually seeded VIN → vehicle decode table (vin_matrix).
 * Prototype implementation of Smart Matching (SRS §2.8.3).
 */
class VinEntry extends Model
{
    protected $table = 'vin_matrix';

    protected $fillable = ['vin', 'vehicle_id', 'notes'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
