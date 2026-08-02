<?php

declare(strict_types=1);

namespace Elvesora\DomainLookup\Laravel\Contracts;

use Elvesora\DomainLookup\Laravel\DomainLookupResult;
use Elvesora\DomainLookup\Laravel\PingResult;

interface DomainLookupClientInterface {
    public function lookup(
        string $companyName,
        ?string $additionalContext = null,
        ?string $requestId = null,
    ): DomainLookupResult;

    public function ping(?string $requestId = null): PingResult;
}
