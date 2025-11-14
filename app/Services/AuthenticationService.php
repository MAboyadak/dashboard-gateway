<?php

namespace App\Services;

use App\Clients\AuthServiceClient;
use App\DTOs\Auth\LoginRequestDTO;
use App\DTOs\Auth\ResetPasswordDTO;
use Exception;
use App\Services\NotificationService;
use App\DTOs\Auth\SendEmailDTO;
use App\Helpers\Helpers;

class AuthenticationService
{
    public function __construct(
        private AuthServiceClient $authClient,
        private NotificationService $notificationService
    ) {
    }

    public function login(LoginRequestDTO $loginData): ?array
    {
        try {
            return $this->authClient->login($loginData);
        } catch (Exception $e) {
            return [];
        }
    }

    public function logout(string $accessToken, string $refreshToken): bool
    {
        try {
            $response = $this->authClient->logout($accessToken, $refreshToken);
            if(!$response) {
                return false;
            }
            // blacklist the user token
            $this->blacklistUserToken($response['user_id']);
            return $response;
        } catch (Exception $e) {
            return false;
        }
    }

    public function refresh(string $refreshToken): ?string
    {
        try {
            return $this->authClient->refresh($refreshToken);
        } catch (Exception $e) {
            return null;
        }
    }

    public function resetPassword(ResetPasswordDTO $resetData, string $email): array
    {
        try {
            $result = $this->authClient->resetPassword($resetData);
            $sendEmailDTO = SendEmailDTO::fromArray([
                'to' => $email,
                'subject' => 'Password Reset Confirmation',
                'message' => 'Your password has been reset successfully.',
            ]);

            $this->notificationService->sendEmail($sendEmailDTO);
            return $result;
        } catch (Exception $e) {
            return [];
        }
    }

    public function isTokenBlacklisted(string $userId, int $tokenIssuedAt): bool
    {
        $blacklistKey = "dashboard_user_blacklist_{$userId}";
        $blacklistedUserIssuedAt = Helpers::getCacheData($blacklistKey);
        
        if ($blacklistedUserIssuedAt === null || $blacklistedUserIssuedAt === false) {
            return false;
        }
        
        return $tokenIssuedAt < $blacklistedUserIssuedAt;
    }

    public function blacklistUserToken(string $userId): bool
    {
        $blacklistKey = "dashboard_user_blacklist_{$userId}";
        $userBlacklistedAt = time();
        $expirationMinutes = (int) ceil(config('auth.jwt.expiration') / 60) + 60; // Add buffer to ensure blacklist persists

        Helpers::setCacheData($blacklistKey, $userBlacklistedAt, $expirationMinutes);
        
        return true;
    }
} 