<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Throwable;

class AppSetting extends Model
{
    public const CACHE_KEY = 'cargotrace:app_settings';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return array<string, ?string>
     */
    public static function allValues(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, now()->addMinutes(5), function (): array {
                return self::query()
                    ->pluck('value', 'key')
                    ->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $values = self::allValues();
        if (! array_key_exists($key, $values) || $values[$key] === null || $values[$key] === '') {
            return $default;
        }

        return $values[$key];
    }

    public static function setValue(string $key, ?string $value, ?int $updatedBy = null): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'updated_by' => $updatedBy,
            ]
        );

        Cache::forget(self::CACHE_KEY);
    }
}
