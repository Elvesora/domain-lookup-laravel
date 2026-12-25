# Elvesora Domain Lookup for Laravel

**Upgrading to 2.0.0.** The API moved to `https://www.elvesora.com`. Remove any old base URL override. `remaining` and `limit` are now nullable and stay null, because the API no longer returns balances.

Self-contained Laravel 12 and 13 client for the [Elvesora Company Domain Lookup API](https://www.elvesora.com/docs/domain-lookup), with auto-discovery, dependency injection, a facade, typed results and exceptions, and publishable configuration.

## Requirements

- PHP 8.2 or later
- PHP `mbstring` and `json` extensions
- Laravel 12 or 13
- An Elvesora API key

Laravel 13 requires PHP 8.3 or later.

Obtain and manage the key through the [Company Domain Lookup documentation](https://www.elvesora.com/docs/domain-lookup). Keep it in server-side configuration; never expose it in browser or mobile client code.

## Installation

```console
composer require elvesora/domain-lookup-laravel
```

The service provider is discovered automatically. This package contains its own API client and does not require `elvesora/domain-lookup-php`.

## Configuration

Add the API key to `.env`:

```dotenv
ELVESORA_DOMAIN_LOOKUP_API_KEY=your-api-key
```

Optional settings:

```dotenv
ELVESORA_DOMAIN_LOOKUP_BASE_URL=https://www.elvesora.com/api
ELVESORA_DOMAIN_LOOKUP_TIMEOUT=100
ELVESORA_DOMAIN_LOOKUP_CONNECT_TIMEOUT=10
ELVESORA_DOMAIN_LOOKUP_USER_AGENT=My-Laravel-App/1.0
```

Timeout values are seconds and must be greater than zero. The connection timeout is capped internally at the total timeout. A custom base URL must be an absolute HTTP or HTTPS URL with a host and cannot contain embedded credentials, a query string, or a fragment. The user agent must be a non-empty string.

Publish the configuration when you need to customize or inspect it:

```console
php artisan vendor:publish --tag=domain-lookup-config
```

Credentials are checked only when the client is first resolved, so package discovery and unrelated Artisan commands do not require an API key.

## Dependency injection

```php
<?php

namespace App\Services;

use Elvesora\DomainLookup\Laravel\Contracts\DomainLookupClientInterface;
use Elvesora\DomainLookup\Laravel\DomainLookupResult;

final class ResolveCompanyDomain
{
    public function __construct(
        private readonly DomainLookupClientInterface $domainLookup,
    ) {
    }

    public function handle(string $companyName): DomainLookupResult
    {
        return $this->domainLookup->lookup($companyName);
    }
}
```

## Facade

```php
use Elvesora\DomainLookup\Laravel\Facades\DomainLookup;

$result = DomainLookup::lookup(
    companyName: 'Acme Corporation',
    additionalContext: 'US software company',
);

if ($result->found) {
    echo $result->domain;
}
```

Check the API key without consuming lookup allowance:

```php
$health = DomainLookup::ping();

echo $health->status; // ok
```

## Result fields

`DomainLookupResult` exposes readonly properties for:

- `companyName`, `normalizedCompanyName`, and `message`
- `domain`, `found`, `confidence`, and `isLive`
- `linkedinUrl`, `industry`, `subIndustry`, and `sector`
- `reasons`, `lowerReasons`, and `cached`
- `remaining` and `limit`, null when the API does not return them
- `requestId` for support and trace correlation

Use `$result->toArray()` or `json_encode($result)` when an array or JSON payload is more convenient. A completed no-match is an HTTP 200 result with `found === false`, `domain === null`, and `confidence === 0`.

`companyName` must be non-empty and no longer than 255 characters. Optional `additionalContext` is trimmed, treats an empty string as absent, and cannot exceed 2,000 characters. A custom request ID must be 8 to 128 characters and may contain only letters, numbers, dots, underscores, colons, and hyphens. Invalid local values are rejected before an HTTP request and consume no lookup credit.

## Errors and retries

```php
use Elvesora\DomainLookup\Laravel\Exception\DomainLookupException;

try {
    $result = DomainLookup::lookup('Acme Corporation');
} catch (\LogicException $exception) {
    // ELVESORA_DOMAIN_LOOKUP_API_KEY is missing from application configuration.
} catch (\InvalidArgumentException $exception) {
    // Invalid lookup input, client configuration, or request ID.
} catch (DomainLookupException $exception) {
    // Remote authentication, validation, usage-limit, API, response, or transport error.
    report($exception);

    if ($exception->retryable) {
        $retryAfter = $exception->retryAfter;
    }
}
```

### Exception reference

| Exception | When it is thrown |
| --- | --- |
| `\LogicException` | The Laravel API-key configuration is missing or another required package configuration value is invalid when the client is resolved. |
| `\InvalidArgumentException` | Client configuration, lookup input, or request ID is invalid; no HTTP request is sent. |
| `AuthenticationException` | The API returns HTTP 401 for an invalid or revoked key. |
| `ValidationException` | The API returns HTTP 422. Use `errors()` for field-level validation messages. |
| `UsageLimitException` | The API returns HTTP 429 because the team does not have enough credits. `limit()` and `remaining()` return null when the API does not send them. |
| `ApiException` | The API returns another non-success HTTP response. HTTP 429 with `errorType` `rate_limited` is temporary: `retryable` is true and `retryAfter` holds the delay in seconds. |
| `InvalidResponseException` | The API response is not valid JSON, is not a JSON object, or violates the expected result contract. |
| `TransportException` | The HTTP client cannot complete the request because of a connection, DNS, TLS, or similar transport failure. |

All package API exceptions extend `Elvesora\DomainLookup\Laravel\Exception\DomainLookupException`. It exposes readonly `statusCode`, `errorType`, `retryable`, `retryAfter`, `responseBody`, and `requestId` properties. API keys are never added to exception messages.

The client does not retry automatically. A completed lookup costs 20 credits, including a cached match or a no-match result. An error response releases the reservation. If the connection drops before you receive a response, check the request before retrying. The request ID does not prevent duplicate charges.

## Testing applications

Replace the interface binding with a test double; no live HTTP request is needed:

```php
$this->app->instance(
    \Elvesora\DomainLookup\Laravel\Contracts\DomainLookupClientInterface::class,
    $fakeDomainLookupClient,
);
```

## Package development

```console
composer install
composer check
```

The test suite uses mocked HTTP responses and sends no requests to the live Elvesora API.

## License

MIT. See [LICENSE](LICENSE).
