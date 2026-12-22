<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Rules\RouterAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class DeployTest extends TestCase
{
    use RefreshDatabase;

    public function test_certificates_are_allowed_only_for_our_own_names(): void
    {
        config(['tenancy.root_domain' => 'netkhata.test', 'app.url' => 'https://netkhata.test']);
        Company::create(['name' => 'Gita', 'subdomain' => 'gita', 'status' => 'active']);

        $this->get('/tls-check?domain=netkhata.test')->assertOk();
        $this->get('/tls-check?domain=gita.netkhata.test')->assertOk();
        $this->get('/tls-check?domain=nobody.netkhata.test')->assertNotFound();
        $this->get('/tls-check?domain=example.org')->assertNotFound();
        $this->get('/tls-check')->assertNotFound();
    }

    public function test_router_address_cannot_point_at_the_servers_own_network(): void
    {
        config(['tenancy.router_blocked_networks' => ['172.31.250.0/24']]);
        $passes = fn (string $ip) => Validator::make(['ip' => $ip], ['ip' => [new RouterAddress]])->passes();

        $this->assertTrue($passes('10.8.0.2'));
        $this->assertFalse($passes('172.31.250.3'));
        $this->assertFalse($passes('127.0.0.1'));
        $this->assertFalse($passes('mysql'));
    }
}
