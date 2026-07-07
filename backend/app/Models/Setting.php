<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type'];

    /** Read a platform setting with type casting (buyer_protection_hours, etc.). */
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = Cache::remember("setting:$key", 300, fn () => static::where('key', $key)->first());

        if (! $row) {
            return $default;
        }

        return match ($row->type) {
            'int' => (int) $row->value,
            'bool' => filter_var($row->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($row->value, true),
            default => $row->value,
        };
    }

    public static function put(string $key, mixed $value, string $type = 'string'): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $type === 'json' ? json_encode($value) : (string) $value, 'type' => $type],
        );
        Cache::forget("setting:$key");
    }
}
