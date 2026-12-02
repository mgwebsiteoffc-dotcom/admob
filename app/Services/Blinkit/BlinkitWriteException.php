<?php

namespace App\Services\Blinkit;

class BlinkitWriteException extends BlinkitApiException
{
    public function __construct(
        string $message,
        int $status = 0,
        ?array $data = null,
        ?int $retryAfter = null,
        bool $writeMayHaveSucceeded = false,
        public readonly array $rowErrors = [],
        public readonly array $savedCampaignIds = [],
    ) {
        parent::__construct($message, $status, $data, $retryAfter, $writeMayHaveSucceeded);
    }
}
