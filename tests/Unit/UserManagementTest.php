<?php

namespace Tests\Unit;

use Tests\TestCase;
use Tests\Traits\AuthenticationTrait;
use Mockery;

class UserManagementTest extends TestCase
{
    use AuthenticationTrait;

    /**
     * Test successful user data retrieval with valid token
     */
    public function test_successful_user_data_retrieval_with_valid_token(): void
    {
        // Arrange
        $role = 'admin';
        $userData = $this->createTestUser(role: $role);
        $token = $this->createJwtToken($userData);
        $expectedPermissions = $this->getRolePermissions($role);

        $this->mockUserManagementClient($role, $expectedPermissions);

        // Act
        $response = $this->getAuthenticatedUserData($token);

        // Assert
        $this->assertUserDataResponse($response, $userData, $expectedPermissions);
    }

    /**
     * Test user data retrieval with cached permissions
     */
    public function test_user_data_retrieval_with_cached_permissions(): void
    {
        // Arrange
        $role = 'manager';
        $userData = $this->createTestUser(role: $role);
        $token = $this->createJwtToken($userData);
        $cachedPermissions = $this->getRolePermissions($role);

        $this->mockUserManagementService($role, $cachedPermissions);
        $this->mockHelpersCache('user_permissions_manager', $cachedPermissions);

        // Act
        $response = $this->getAuthenticatedUserData($token);

        // Assert
        $this->assertUserDataResponse($response, $userData, $cachedPermissions);
    }

    /**
     * Test caching behavior for permissions
     */
    public function test_permissions_caching_behavior(): void
    {
        // Arrange
        $role = 'admin';
        $userData = $this->createTestUser(role: $role);
        $token = $this->createJwtToken($userData);
        $expectedPermissions = $this->getRolePermissions($role  );

        $this->mockUserManagementClient('admin', $expectedPermissions);
        $this->mockHelpersCache('user_permissions_admin', $expectedPermissions);

        // Act & Assert - First request
        $response1 = $this->getAuthenticatedUserData($token);
        $response1->assertStatus(200);

        // Act & Assert - Second request (should use cached data)
        $response2 = $this->getAuthenticatedUserData($token);
        $response2->assertStatus(200);
    }
    
    /**
     * Test successful user creation (happy path)
     */
    public function test_successful_user_creation(): void
    {
        $manager = $this->createTestUser(role: 'admin');
        $token = $this->createJwtToken($manager);
        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'branch_ids' => ['branch-1', 'branch-2'],
            'country_code' => '+966',
            'phone_number' => '555123456',
            'is_poc' => true,
            'role' => 'staff',
        ];
        $expectedResponse = array_merge($userData, ['id' => 'user-999']);

        $mockUserManagementService = Mockery::mock(\App\Services\UserManagementService::class);
        $mockUserManagementService->shouldReceive('addUser')
            ->once()
            ->with(Mockery::type(\App\DTOs\UserManagement\UserUpsertDTO::class))
            ->andReturn($expectedResponse);
        $this->app->singleton(\App\Services\UserManagementService::class, function () use ($mockUserManagementService) {
            return $mockUserManagementService;
        });

        $response = $this->postJson('/api/users', $userData, [
            'Authorization' => "Bearer {$token}"
        ]);

        $response->assertStatus(201)
            ->assertJson($expectedResponse);
    }

    /**
     * Test user creation when downstream service returns error (sad path)
     */
    public function test_user_creation_downstream_service_error(): void
    {
        $manager = $this->createTestUser(role: 'admin');
        $token = $this->createJwtToken($manager);
        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'branch_ids' => ['branch-1'],
            'country_code' => '+966',
            'phone_number' => '555123456',
            'is_poc' => true,
            'role' => 'staff',
        ];

        $mockUserManagementService = Mockery::mock(\App\Services\UserManagementService::class);
        $mockUserManagementService->shouldReceive('addUser')
            ->once()
            ->andThrow(new \Exception('Downstream service error'));
        $this->app->singleton(\App\Services\UserManagementService::class, function () use ($mockUserManagementService) {
            return $mockUserManagementService;
        });

        $response = $this->postJson('/api/users', $userData, [
            'Authorization' => "Bearer {$token}"
        ]);

        $response->assertStatus(500)
            ->assertJsonStructure(['message']);
    }
    
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
} 