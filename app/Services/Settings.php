<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Settings
{
    public const CACHE_KEY = 'app.settings';

    /** @var array<string, mixed>|null */
    private ?array $resolved = null;

    private const PUBLIC_KEYS = ['store_name', 'currency_code', 'currency_symbol', 'test_mode_message'];

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'store_name' => config('app.name'),
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'low_stock_threshold' => 5,
            'test_mode_message' => 'This is a testing site only. No real payment will be taken.',
        ];
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $stored = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Setting::query()->pluck('value', 'key')->all(),
        );

        $values = array_merge($this->defaults(), array_filter($stored, fn ($v) => $v !== null));
        $values['low_stock_threshold'] = (int) $values['low_stock_threshold'];

        return $this->resolved = $values;
    }

    /**
     * Persist the given values. Keys that are not in the defaults are ignored;
     * all writes happen in one transaction.
     *
     * @param  array<string, mixed>  $values
     */
    public function set(array $values): void
    {
        $values = array_intersect_key($values, $this->defaults());

        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
            }
        });

        Cache::forget(self::CACHE_KEY);
        $this->resolved = null;
    }

    /**
     * @return array<string, mixed>
     */
    public function public(): array
    {
        return array_intersect_key($this->all(), array_flip(self::PUBLIC_KEYS));
    }
}
