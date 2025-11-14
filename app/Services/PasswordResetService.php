<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Services\Graylog\Log;
use App\Helpers\Helpers;

class PasswordResetService
{
    private const TOKEN_PREFIX = 'password_reset_token:';
    private const EMAIL_TOKEN_PREFIX = 'password_reset_email:';
    private const TTL_MINUTES = 60; // 1 hour

    /**
     * Generate and store a password reset token for a user
     * 
     * @param string $email
     * @param string $userId
     * @return array Returns ['token' => string, 'expires_at' => string]
     */
    public function generateToken(string $email, string $userId): array
    {
        // Invalidate any existing token for this email first
        $this->invalidateExistingTokenForEmail($email);

        // Generate a secure random token
        $token = Str::random(64);
        
        // Store token data in Redis with 1 hour TTL
        $cacheKey = self::TOKEN_PREFIX . $token;
        $tokenData = [
            'email' => $email,
            'user_id' => $userId,
            'created_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->toIso8601String(),
        ];

        Helpers::rememberData($cacheKey, self::TTL_MINUTES, function () use ($tokenData) {
            return $tokenData;
        });

        // Store the current token for this email (for quick lookup and invalidation)
        $emailTokenKey = self::EMAIL_TOKEN_PREFIX . $email;
        Helpers::rememberData($emailTokenKey, self::TTL_MINUTES, function () use ($token) {
            return $token;
        });

        Log::info('Password reset token generated', [
            'email' => $email,
            'user_id' => $userId,
        ]);

        return [
            'token' => $token,
            'expires_at' => $tokenData['expires_at'],
        ];
    }

    /**
     * Validate a password reset token
     * 
     * @param string $token
     * @return array|null Returns token data if valid, null if invalid/expired
     */
    public function validateToken(string $token): ?array
    {
        $cacheKey = self::TOKEN_PREFIX . $token;
        $tokenData = Cache::get($cacheKey);

        if (!$tokenData) {
            Log::warning('Password reset token not found or expired', [
                'token_prefix' => substr($token, 0, 8) . '...',
            ]);
            return null;
        }

        // Verify the token hasn't expired (double-check since Redis TTL should handle this)
        $expiresAt = \Carbon\Carbon::parse($tokenData['expires_at']);
        if ($expiresAt->isPast()) {
            Cache::forget($cacheKey);
            Log::warning('Password reset token expired', [
                'email' => $tokenData['email'] ?? 'unknown',
            ]);
            return null;
        }

        return $tokenData;
    }

    /**
     * Invalidate a token after successful password reset
     * 
     * @param string $token
     * @return bool
     */
    public function invalidateToken(string $token): bool
    {
        $cacheKey = self::TOKEN_PREFIX . $token;
        
        // Get token data to find email before deleting
        $tokenData = Cache::get($cacheKey);
        $email = $tokenData['email'] ?? null;

        $deleted = Cache::forget($cacheKey);

        // Also remove the email-to-token mapping
        if ($email) {
            $emailTokenKey = self::EMAIL_TOKEN_PREFIX . $email;
            Cache::forget($emailTokenKey);
        }

        if ($deleted) {
            Log::info('Password reset token invalidated', [
                'token_prefix' => substr($token, 0, 8) . '...',
                'email' => $email ?? 'unknown',
            ]);
        }

        return $deleted;
    }

    private function invalidateExistingTokenForEmail(string $email): void
    {
        $emailTokenKey = self::EMAIL_TOKEN_PREFIX . $email;
        $existingToken = Helpers::getCacheData($emailTokenKey);

        if ($existingToken) {
            // Invalidate the old token
            $oldTokenKey = self::TOKEN_PREFIX . $existingToken;
            Helpers::forgetData($oldTokenKey);
            Helpers::forgetData($emailTokenKey);
        }
    }
}

