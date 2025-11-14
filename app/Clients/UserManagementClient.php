<?php

namespace App\Clients;

use App\DTOs\UserManagement\GetUsersDTO;
use App\DTOs\UserManagement\UserUpsertDTO;

class UserManagementClient extends BaseHttpClient
{
    public function __construct()
    {
        parent::__construct();
        $this->baseUrl = config('services.base_service_url');
        // $this->baseUrl = "http://127.0.0.1:8001";
    }

    public function getRolePermissions(string $role): array
    {
        $response = $this->request('GET', "/api/dashboard/role-permissions", data:['role' => $role]);

        return $response['data'] ?? [];
    }

    public function getUsers(GetUsersDTO $getUsersDTO): array
    {
        $response = $this->request('GET', "/api/dashboard/users", data: $getUsersDTO->toSnakeCaseArray());
        return $response['data'] ?? [];
    }

    public function addUser(UserUpsertDTO $userUpsertDTO): array
    {
        $response = $this->request('POST', "/api/dashboard/users", data: $userUpsertDTO->toSnakeCaseArray());
        return $response['data'] ?? [];
    }

    public function editUser(string $userId, UserUpsertDTO $userUpsertDTO): array
    {
        $response = $this->request('PUT', "/api/dashboard/users/{$userId}", data: $userUpsertDTO->toSnakeCaseArray());
        return $response['data'] ?? [];
    }

    public function deleteUser(string $userId): bool|array
    {
        $response = $this->request('DELETE', "/api/dashboard/users/{$userId}");
        return $response['data'] ?? true;
    }

    public function getUserDetails(string $userId, string $currentUserRole): array
    {
        $response = $this->request('GET', "/api/dashboard/users/{$userId}", data: ['current_user_role' => $currentUserRole]);
        return $response['data'] ?? [];
    }

    public function getUserByEmail(string $email): array
    {
        $response = $this->request('GET', "/api/dashboard/users/get-by-email", data: ['email' => $email]);
        return $response['data'] ?? [];
    }

} 