<?php

namespace Tests\Traits;

use App\Clients\UserManagementClient;
use App\Helpers\Helpers;
use App\Services\UserManagementService;
use Mockery;
use Firebase\JWT\JWT;

trait AuthenticationTrait
{
    /**
     * Create a JWT token for testing
     */
    protected function createJwtToken(array $userData): string
    {
        $payload = [
            'iss' => 'dashboard-service',
            'aud' => 'dashboard-users',
            'iat' => time(),
            'exp' => time() + 3600,
            'sub' => $userData['id'],
            'user' => $userData
        ];

        return JWT::encode($payload, config('app.jwt_key'), config('auth.jwt.algorithm'));
    }

    /**
     * Create a test user with default data
     */
    protected function createTestUser(string $id = 'user-123', string $role = 'admin'): array
    {
        return [
            'id' => $id,
            'email' => "test-{$id}@example.com",
            'name' => "Test User {$id}",
            'role' => $role
        ];
    }

    /**
     * Mock AuthServiceClient with role permissions
     */
    protected function mockUserManagementClient(string $role, array $permissions, int $times = 1): void
    {
        $mockUserManagementClient = Mockery::mock(UserManagementClient::class);
        $mockUserManagementClient->shouldReceive('getRolePermissions')
            ->times($times)
            ->with($role)
            ->andReturn($permissions);

        $this->app->singleton(UserManagementClient::class, function () use ($mockUserManagementClient) {
            return $mockUserManagementClient;
        });
    }

    /**
     * Mock UserManagementService with role permissions
     */
    protected function mockUserManagementService(string $role, array $permissions, int $times = 1): void
    {
        $mockUserManagementService = Mockery::mock(UserManagementService::class);
        $mockUserManagementService->shouldReceive('getRolePermissions')
            ->times($times)
            ->with($role)
            ->andReturn($permissions);

        $this->app->singleton(UserManagementService::class, function () use ($mockUserManagementService) {
            return $mockUserManagementService;
        });
    }

    /**
     * Mock Helpers for caching
     */
    protected function mockHelpersCache(string $cacheKey, array $permissions, int $cacheDuration = 60 * 60 * 24): void
    {
        $this->mock(Helpers::class, function ($mock) use ($cacheKey, $permissions, $cacheDuration) {
            $mock->shouldReceive('rememberData')
                ->with($cacheKey, $cacheDuration, Mockery::any())
                ->andReturn($permissions);
        });
    }

    /**
     * Mock Helpers to simulate cache miss (first call) and hit (subsequent calls)
     */
    protected function mockHelpersCacheWithMiss(string $cacheKey, array $permissions, int $cacheDuration = 60 * 60 * 24): void
    {
        $this->mock(Helpers::class, function ($mock) use ($cacheKey, $permissions, $cacheDuration) {
            $mock->shouldReceive('rememberData')
                ->with($cacheKey, $cacheDuration, Mockery::any())
                ->andReturnUsing(function ($key, $duration, $callback) use ($permissions) {
                    return $callback();
                });
        });
    }

    /**
     * Make authenticated request to user endpoint
     */
    protected function getAuthenticatedUserData(string $token): \Illuminate\Testing\TestResponse
    {
        return $this->getJson('/api/users/me', [
            'Authorization' => "Bearer {$token}"
        ]);
    }

    /**
     * Make authenticated request to any endpoint
     */
    protected function getAuthenticatedRequest(string $endpoint, string $token, array $headers = []): \Illuminate\Testing\TestResponse
    {
        return $this->getJson($endpoint, array_merge([
            'Authorization' => "Bearer {$token}"
        ], $headers));
    }

    /**
     * Make authenticated POST request
     */
    protected function postAuthenticatedRequest(string $endpoint, string $token, array $data = [], array $headers = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson($endpoint, $data, array_merge([
            'Authorization' => "Bearer {$token}"
        ], $headers));
    }

    /**
     * Assert response contains user data with permissions
     */
    protected function assertUserDataResponse(\Illuminate\Testing\TestResponse $response, array $expectedUserData, array $expectedPermissions): void
    {
        $response->assertStatus(200)
            ->assertJson([
                'id' => $expectedUserData['id'],
                'email' => $expectedUserData['email'],
                'name' => $expectedUserData['name'],
                'role' => $expectedUserData['role'],
                'permissions' => $expectedPermissions
            ]);
    }

    protected function getRolePermissions(string $role): array
    {
        switch ($role) {
            case 'admin':
                return ['read', 'write', 'delete', 'admin'];
            case 'manager':
                return ['read', 'write'];
            default:
                return ['read'];
        }
    }
} 