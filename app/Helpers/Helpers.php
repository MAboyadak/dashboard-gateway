<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Cache;
use App\Services\Graylog\Log;
use Closure;
use Illuminate\Support\Str;

class Helpers {

    public static function rememberData(string $key, int $minutes, Closure $callback): mixed
    {
        try {
            return Cache::remember($key, \Carbon\Carbon::now()->addMinutes($minutes), $callback);
        } catch (\Exception $e) {
            Log::error('Cache remember error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return $callback();
        }
    }

    public static function forgetData(string $key): bool
    {
        try {
            return Cache::forget($key);
        } catch (\Exception $e) {
            Log::error('Cache forget error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return false;
        }
    }

    public static function getCacheData(string $key): mixed
    {
        try {
            return Cache::get($key);
        } catch (\Exception $e) {
            Log::error('Cache get error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return null;
        }
    }

    public static function setCacheData(string $key, mixed $value, int $minutes): bool
    {
        try {
            return Cache::put($key, $value, \Carbon\Carbon::now()->addMinutes($minutes));
        } catch (\Exception $e) {
            Log::error('setCacheData error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return false;
        }
    }

    public static function toSnakeCaseArray(array $array): array
    {
        $snakeCaseArray = [];
        foreach ($array as $key => $value) {
            $snakeCaseKey = Str::snake($key);
            $snakeCaseArray[$snakeCaseKey] = (is_array($value) && !empty($value)) ? self::toSnakeCaseArray($value) : $value;
        }
        return $snakeCaseArray;
    }

    /**
     * Capture request context data for audit events
     * This is needed for queued events where the original request context is lost
     */
    public static function getRequestContext(): array
    {
        $request = request();
        
        return [
            'trace_id' => app('trace_id'),
            'ip_address' => $request->ip(),
            'request_method' => $request->method(),
            'request_url' => $request->fullUrl(),
            'service' => 'dashboard',
        ];
    }
}