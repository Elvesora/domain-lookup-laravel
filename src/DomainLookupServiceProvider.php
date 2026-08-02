<?php

declare(strict_types=1);

namespace Elvesora\DomainLookup\Laravel;

use Elvesora\DomainLookup\Laravel\Contracts\DomainLookupClientInterface;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use LogicException;

final class DomainLookupServiceProvider extends ServiceProvider {
    public function register(): void {
        $this->mergeConfigFrom($this->configPath(), 'domain-lookup');

        $this->app->singleton(
            DomainLookupClientInterface::class,
            function (Container $container): DomainLookupClientInterface {
                $config = $container->make(ConfigRepository::class);

                return new Client(
                    apiKey: $this->requiredString($config, 'domain-lookup.api_key'),
                    baseUrl: $this->requiredString($config, 'domain-lookup.base_url'),
                    timeout: $this->requiredNumber($config, 'domain-lookup.timeout'),
                    connectTimeout: $this->requiredNumber($config, 'domain-lookup.connect_timeout'),
                    userAgent: $this->requiredString($config, 'domain-lookup.user_agent'),
                );
            },
        );

        $this->app->alias(DomainLookupClientInterface::class, Client::class);
    }

    public function boot(): void {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            $this->configPath() => config_path('domain-lookup.php'),
        ], 'domain-lookup-config');
    }

    private function configPath(): string {
        return dirname(__DIR__).'/config/domain-lookup.php';
    }

    private function requiredString(ConfigRepository $config, string $key): string {
        $value = $config->get($key);
        if (!is_string($value) || trim($value) === '') {
            if ($key === 'domain-lookup.api_key') {
                throw new LogicException('Domain Lookup is not configured. Set ELVESORA_DOMAIN_LOOKUP_API_KEY.');
            }

            throw new LogicException(sprintf('Domain Lookup configuration value "%s" must be a non-empty string.', $key));
        }

        return $value;
    }

    private function requiredNumber(ConfigRepository $config, string $key): float {
        $value = $config->get($key);
        if (!is_int($value) && !is_float($value) && !is_numeric($value)) {
            throw new LogicException(sprintf('Domain Lookup configuration value "%s" must be numeric.', $key));
        }

        return (float) $value;
    }
}
