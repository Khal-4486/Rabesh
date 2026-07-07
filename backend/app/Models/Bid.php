<?php

namespace App\Models;

use App\Enums\BidStatus;
use App\Enums\PartCondition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bid extends Model
{
    protected $fillable = [
        'part_request_id', 'merchant_id', 'price', 'condition',
        'availability', 'photo_path', 'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'condition' => PartCondition::class,
            'status' => BidStatus::class,
        ];
    }

    public function partRequest(): BelongsTo
    {
        return $this->belongsTo(PartRequest::class);
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merchant_id');
    }
}
