<?php

declare(strict_types=1);

namespace Elvesora\DomainLookup\Laravel\Tests;

use Elvesora\DomainLookup\Laravel\Contracts\DomainLookupClientInterface;
use Elvesora\DomainLookup\Laravel\DomainLookupResult;
use Elvesora\DomainLookup\Laravel\Facades\DomainLookup;
use Elvesora\DomainLookup\Laravel\PingResult;

final class DomainLookupFacadeTest extends TestCase {
    protected function tearDown(): void {
        DomainLookup::clearResolvedInstance(DomainLookupClientInterface::class);

        parent::tearDown();
    }

    public function test_the_facade_forwards_lookup_and_ping_calls_to_the_bound_client(): void {
        $lookupResult = DomainLookupResult::fromArray($this->lookupPayload(), 'lookup-response-id');
        $pingResult = PingResult::fromArray(['status' => 'ok'], 'ping-response-id');
        $fake = new RecordingDomainLookupClient($lookupResult, $pingResult);

        $this->appInstance()->instance(DomainLookupClientInterface::class, $fake);
        DomainLookup::clearResolvedInstance(DomainLookupClientInterface::class);

        $actualLookup = DomainLookup::lookup('Acme Corporation', 'US software company', 'lookup-request-id');
        $actualPing = DomainLookup::ping('ping-request-id');

        self::assertSame($lookupResult, $actualLookup);
        self::assertSame($pingResult, $actualPing);
        self::assertSame([
            ['Acme Corporation', 'US software company', 'lookup-request-id'],
        ], $fake->lookupCalls);
        self::assertSame([['ping-request-id']], $fake->pingCalls);
    }

    /**
     * @return array<string, mixed>
     */
    private function lookupPayload(): array {
        return [
            'success' => true,
            'message' => 'Company lookup completed',
            'company_name' => 'Acme Corporation',
            'normalized_company_name' => 'acme corporation',
            'domain' => 'acme.com',
            'linkedin_url' => null,
            'industry' => 'Software',
            'sub_industry' => null,
            'sector' => 'Technology',
            'confidence' => 92,
            'is_live' => true,
            'reasons' => [],
            'lower_reasons' => [],
            'cached' => false,
            'found' => true,
            'remaining' => 95,
            'limit' => 100,
        ];
    }
}

final class RecordingDomainLookupClient implements DomainLookupClientInterface {
    /** @var list<array{string, string|null, string|null}> */
    public array $lookupCalls = [];

    /** @var list<array{string|null}> */
    public array $pingCalls = [];

    public function __construct(
        private readonly DomainLookupResult $lookupResult,
        private readonly PingResult $pingResult,
    ) {
    }

    public function lookup(
        string $companyName,
        ?string $additionalContext = null,
        ?string $requestId = null,
    ): DomainLookupResult {
        $this->lookupCalls[] = [$companyName, $additionalContext, $requestId];

        return $this->lookupResult;
    }

    public function ping(?string $requestId = null): PingResult {
        $this->pingCalls[] = [$requestId];

        return $this->pingResult;
    }
}
