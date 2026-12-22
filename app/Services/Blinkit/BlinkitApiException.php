<?php

namespace App\Services\Blinkit;

use RuntimeException;

class BlinkitApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?array $data = null,
        public readonly ?int $retryAfter = null,
        public readonly bool $writeMayHaveSucceeded = false,
    ) {
        parent::__construct($message, $status);
    }

    public function isRateLimited(): bool { return $this->status === 429; }
    public function isWorkInProgress(): bool { return $this->status === 409; }
    public function isUnauthorized(): bool { return $this->status === 401; }
    public function isCampaignTypeNotEnabled(): bool
    {
        return $this->status === 400
            && str_contains(strtolower($this->getMessage()), 'not enabled for given advertiser');
    }
    public function isRetryableRead(): bool { return in_array($this->status, [429, 500, 502, 503, 504], true); }
}
