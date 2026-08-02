<?php

declare(strict_types=1);

namespace Elvesora\DomainLookup\Laravel\Facades;

use Elvesora\DomainLookup\Laravel\Contracts\DomainLookupClientInterface;
use Elvesora\DomainLookup\Laravel\DomainLookupResult;
use Elvesora\DomainLookup\Laravel\PingResult;
use Illuminate\Support\Facades\Facade;

/**
 * @method static DomainLookupResult lookup(string $companyName, ?string $additionalContext = null, ?string $requestId = null)
 * @method static PingResult ping(?string $requestId = null)
 *
 * @see DomainLookupClientInterface
 */
final class DomainLookup extends Facade {
    protected static function getFacadeAccessor(): string {
        return DomainLookupClientInterface::class;
    }
}
