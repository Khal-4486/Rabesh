<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartImage extends Model
{
    protected $fillable = ['part_id', 'path', 'is_primary'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function part(): BelongsTo
    {
        return $this->belongsTo(Part::class);
    }
}
