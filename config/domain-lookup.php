<?php

declare(strict_types=1);

use Elvesora\DomainLookup\Laravel\Client;

return [
    'api_key' => env('ELVESORA_DOMAIN_LOOKUP_API_KEY'),

    'base_url' => env('ELVESORA_DOMAIN_LOOKUP_BASE_URL', Client::DEFAULT_BASE_URL),

    'timeout' => (float) env('ELVESORA_DOMAIN_LOOKUP_TIMEOUT', 100),

    'connect_timeout' => (float) env('ELVESORA_DOMAIN_LOOKUP_CONNECT_TIMEOUT', 10),

    'user_agent' => env('ELVESORA_DOMAIN_LOOKUP_USER_AGENT', 'Elvesora-Domain-Lookup-Laravel'),
];
