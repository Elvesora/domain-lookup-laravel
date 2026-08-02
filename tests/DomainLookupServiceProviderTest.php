<?php

declare(strict_types=1);

namespace Elvesora\DomainLookup\Laravel\Tests;

use Elvesora\DomainLookup\Laravel\Client;
use Elvesora\DomainLookup\Laravel\Contracts\DomainLookupClientInterface;
use Elvesora\DomainLookup\Laravel\DomainLookupServiceProvider;
use LogicException;

final class DomainLookupServiceProviderTest extends TestCase {
    public function test_it_merges_defaults_without_resolving_credentials_during_boot(): void {
        self::assertSame(Client::DEFAULT_BASE_URL, config('domain-lookup.base_url'));
        self::assertSame(100.0, config('domain-lookup.timeout'));
        self::assertSame(10.0, config('domain-lookup.connect_timeout'));
        self::assertFalse($this->appInstance()->resolved(DomainLookupClientInterface::class));
    }

    public function test_it_resolves_one_configured_client_for_interface_and_concrete_types(): void {
        config()->set([
            'domain-lookup.api_key' => 'test-api-key',
            'domain-lookup.base_url' => 'https://domain-lookup.example/api/',
            'domain-lookup.timeout' => 75,
            'domain-lookup.connect_timeout' => 6,
            'domain-lookup.user_agent' => 'Example-Laravel-App/1.0',
        ]);

        $client = $this->appInstance()->make(DomainLookupClientInterface::class);

        self::assertInstanceOf(Client::class, $client);
        self::assertSame($client, $this->appInstance()->make(DomainLookupClientInterface::class));
        self::assertSame($client, $this->appInstance()->make(Client::class));
        self::assertSame('https://domain-lookup.example/api', $client->baseUrl());
        self::assertSame(75.0, $client->timeout());
        self::assertSame(6.0, $client->connectTimeout());
    }

    public function test_missing_api_key_fails_only_when_the_client_is_resolved(): void {
        config()->set('domain-lookup.api_key');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Set ELVESORA_DOMAIN_LOOKUP_API_KEY');

        $this->appInstance()->make(DomainLookupClientInterface::class);
    }

    public function test_it_registers_the_publishable_configuration(): void {
        $source = dirname(__DIR__).'/config/domain-lookup.php';
        $paths = DomainLookupServiceProvider::pathsToPublish(
            DomainLookupServiceProvider::class,
            'domain-lookup-config',
        );

        self::assertArrayHasKey($source, $paths);
        self::assertSame(config_path('domain-lookup.php'), $paths[$source]);
    }
}
