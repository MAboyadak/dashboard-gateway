<?php

namespace App\Clients;

use App\DTOs\Auth\LoginRequestDTO;
use App\DTOs\Auth\ResetPasswordDTO;

class AuthServiceClient extends BaseHttpClient
{
    public function __construct()
    {
        parent::__construct();
        $this->baseUrl = config('services.base_service_url');
        // $this->baseUrl = "http://127.0.0.1:8001";
    }

    public function login(LoginRequestDTO $loginData): array
    {
        $response = $this->request('POST', '/api/dashboard/auth/login', $loginData->toArray());

        return [
            'token' => $response['data']['token'] ?? '',
            'refresh_token' => $response['data']['refresh_token'] ?? ''
        ];     
    }

    public function logout(string $accessToken, string $refreshToken): bool
    {
        $response = $this->request(method:'POST', endpoint:'/api/dashboard/auth/logout', data:['refresh_token' => $refreshToken], headers:array_merge($this->addAuthToken($accessToken)));

        return $response['status'] === 200;
    }

    public function refresh(string $refreshToken): string
    {
        $response = $this->request(method:'POST', endpoint:'/api/dashboard/auth/refresh', data:['refresh_token' => $refreshToken]);
        return $response['data']['token'] ?? '';
    }

    public function resetPassword(ResetPasswordDTO $resetData): array
    {
        $response = $this->request('POST', '/api/dashboard/auth/reset-password', $resetData->toSnakeCaseArray());

        return $response['data'] ?? [];
    }
} 