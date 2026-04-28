<?php

namespace Modules\AdminSettings\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class OptionStore
{
    protected static ?bool $hasOptionsTable = null;

    /**
     * @var array<string, mixed>
     */
    protected array $resolvedValues = [];

    protected function cacheKey(string $key): string
    {
        return "options.v2.{$key}";
    }

    public function get(string $key, mixed $default = null): mixed
    {
        try {
            if (! $this->hasOptionsTable()) {
                return $default;
            }

            if (array_key_exists($key, $this->resolvedValues)) {
                return $this->resolvedValues[$key];
            }

            $payload = Cache::rememberForever($this->cacheKey($key), function () use ($key) {
                $value = DB::table('options')->where('name', $key)->value('value');

                return [
                    'exists' => $value !== null,
                    'value' => $value,
                ];
            });

            if (! is_array($payload) || ! ($payload['exists'] ?? false)) {
                $this->resolvedValues[$key] = $default;

                return $default;
            }

            return $this->resolvedValues[$key] = $payload['value'];
        } catch (Throwable) {
            return $default;
        }
    }

    public function set(string $key, mixed $value): void
    {
        try {
            if (! $this->hasOptionsTable()) {
                return;
            }

            DB::table('options')->updateOrInsert(
                ['name' => $key],
                ['value' => is_scalar($value) || $value === null ? $value : json_encode($value)]
            );

            $this->resolvedValues[$key] = $value;
            Cache::forget("options.{$key}");
            Cache::forget($this->cacheKey($key));
        } catch (Throwable) {
            //
        }
    }

    public function forget(string $key): void
    {
        try {
            if (! $this->hasOptionsTable()) {
                return;
            }

            DB::table('options')->where('name', $key)->delete();
            unset($this->resolvedValues[$key]);
            Cache::forget("options.{$key}");
            Cache::forget($this->cacheKey($key));
        } catch (Throwable) {
            //
        }
    }

    protected function hasOptionsTable(): bool
    {
        if (self::$hasOptionsTable !== null) {
            return self::$hasOptionsTable;
        }

        return self::$hasOptionsTable = Schema::hasTable('options');
    }
}
