<?php

namespace App\Services\Blinkit;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Token-bucket-ish limiter for Blinkit's 200 requests/minute per API key,
 * counted separately for each method + path.
 *
 * We use the cache atomic increment with a per-clock-minute key and back off
 * if the bucket is full. This is intentionally conservative.
 */
class BlinkitRateLimiter
{
    public function __construct(private readonly int $maxPerMinute = 200)
    {
    }

    public function keyFor(string $apiKey, string $method, string $path): string
    {
        // Normalise campaign detail paths so /campaigns/{id} share one bucket.
        $normalised = preg_replace('#/campaigns/\d+#', '/campaigns/{id}', $path);
        $window = now()->format('YmdHi');
        return 'blinkit_rl:'.md5($apiKey).':'.$method.':'.$normalised.':'.$window;
    }

    public function attempt(string $apiKey, string $method, string $path): bool
    {
        $key = $this->keyFor($apiKey, $method, $path);
        $count = (int) Cache::get($key, 0);

        if ($count >= $this->maxPerMinute) {
            return false;
        }

        Cache::add($key, 0, now()->addMinutes(2));
        Cache::increment($key);

        return true;
    }

    public function remaining(string $apiKey, string $method, string $path): int
    {
        $count = (int) Cache::get($this->keyFor($apiKey, $method, $path), 0);
        return max(0, $this->maxPerMinute - $count);
    }

    public function secondsUntilNextWindow(): int
    {
        return 60 - (int) now()->format('s');
    }

    public function waitForSlot(string $apiKey, string $method, string $path, int $maxWait = 65): void
    {
        $waited = 0;
        while (! $this->attempt($apiKey, $method, $path)) {
            $sleep = min(2, $maxWait - $waited);
            if ($sleep <= 0) {
                throw new BlinkitApiException('Local rate limiter: could not acquire slot within '.$maxWait.'s', 429);
            }
            Log::channel('blinkit')->info('rate-limit wait', ['path' => $path, 'sleep' => $sleep]);
            sleep($sleep);
            $waited += $sleep;
        }
    }
}
