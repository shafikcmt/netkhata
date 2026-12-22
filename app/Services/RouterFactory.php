<?php

namespace App\Services;

use App\Domain\Router\LineResult;
use App\Domain\Router\ManualDriver;
use App\Domain\Router\MikrotikPppoeDriver;
use App\Domain\Router\RouterDriver;
use App\Domain\Router\RouterOsClient;
use App\Models\Customer;
use App\Models\Router;

class RouterFactory
{
    public function for(Customer $customer): RouterDriver
    {
        $router = $customer->router;
        if ($router === null || $router->mode !== 'mikrotik' || ! $customer->pppoe_username) {
            return new ManualDriver;
        }

        // Connects only when used, so an unreachable router is reported like any other failure.
        return new class($this, $router) implements RouterDriver
        {
            public function __construct(private RouterFactory $factory, private Router $router) {}

            public function suspend(string $username): LineResult
            {
                return (new MikrotikPppoeDriver($this->factory->connect($this->router)))->suspend($username);
            }

            public function restore(string $username): LineResult
            {
                return (new MikrotikPppoeDriver($this->factory->connect($this->router)))->restore($username);
            }
        };
    }

    public function connect(Router $router): RouterOsClient
    {
        $port = $router->port ?: ($router->use_tls ? 8729 : 8728);
        $client = RouterOsClient::connect((string) $router->host, $port, 5, $router->use_tls);
        $client->login((string) $router->username, (string) $router->password);

        return $client;
    }
}
