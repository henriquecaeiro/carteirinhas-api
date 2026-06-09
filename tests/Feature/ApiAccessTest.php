<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAccessTest extends TestCase
{
    public function test_health_endpoint_returns_successful_response(): void
    {
        $response = $this->getJson('/api/health');

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'API disponível.',
            ]);
    }

    public function test_protected_endpoint_requires_bearer_token(): void
    {
        $response = $this->getJson('/api/carteirinha');

        $response
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Token de autenticação não informado.',
            ]);
    }
}
