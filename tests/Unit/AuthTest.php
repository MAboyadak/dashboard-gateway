<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\AuthenticationService;
use App\DTOs\Auth\LoginRequestDTO;
use Mockery;
use Firebase\JWT\JWT;
use Tests\Traits\AuthenticationTrait;

class AuthTest extends TestCase
{
    use AuthenticationTrait;

    public function test_successful_login(): void
    {
        $mockAuthService = Mockery::mock(AuthenticationService::class);
        
        $responseData = [
            'token' => 'test-token',
            'refresh_token' => 'test-refresh-token'
        ];

        $mockAuthService->shouldReceive('login')
            ->once()
            ->with(Mockery::type(LoginRequestDTO::class))
            ->andReturn($responseData);

        $this->app->singleton(AuthenticationService::class, function () use ($mockAuthService) {
            return $mockAuthService;
        });

        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'refresh_token']);
    }

    public function test_login_service_error(): void
    {
        $mockAuthService = Mockery::mock(AuthenticationService::class);
        
        $mockAuthService->shouldReceive('login')
            ->once()
            ->andReturn([]);

        $this->app->singleton(AuthenticationService::class, function () use ($mockAuthService) {
            return $mockAuthService;
        });

        $response = $this->postJson('/api/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password123'
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Authentication failed'
            ]);
    }

    public function test_logout(): void
    {
        $userData = $this->createTestUser(role: 'admin');

        $token = $this->createJwtToken($userData);
        
        $mockAuthService = Mockery::mock(AuthenticationService::class);
        
        $mockAuthService->shouldReceive('logout')
            ->once()
            ->with($token, 'valid-refresh-token')
            ->andReturn(true);
              
        $this->app->singleton(AuthenticationService::class, function () use ($mockAuthService) {
            return $mockAuthService;
        });

        $response = $this->postJson('/api/auth/logout', [
            'refresh_token' => 'valid-refresh-token'
        ], [
            'Authorization' => "Bearer {$token}"
        ]);

        $response->assertStatus(200);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
