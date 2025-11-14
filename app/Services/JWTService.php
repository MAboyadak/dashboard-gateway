<?php

namespace App\Services;

use App\Helpers\Helpers;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

class JWTService
{
    /**
     * The JWT secret key.
     *
     * @var string
     */
    protected $secret;

    /**
     * The JWT algorithm.
     *
     * @var string
     */
    protected $algorithm;

    /**
     * The JWT expiration time in seconds.
     *
     * @var int
     */
    protected $expiration;

    /**
     * The JWT refresh expiration time in seconds.
     *
     * @var int
     */
    protected $refreshExpiration;

    /**
     * The Neo4j user service instance.
     *
     * @var AuthenticationService
     */
    protected $authenticationService;

    /**
     * Create a new JWT service instance.
     */
    public function __construct(AuthenticationService $authenticationService)
    {
        $this->secret = config('app.jwt_key');
        $this->algorithm = config('auth.jwt.algorithm', 'HS256');
        $this->authenticationService = $authenticationService;
    }

    /**
     * Validate and decode a JWT token.
     *
     * @param string $token
     * @return array|string Returns payload array on success, error type string on failure
     */
    public function validateToken($token)
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, $this->algorithm));
            $payload = json_decode(json_encode($decoded), true);

            if (!$this->validatePayload($payload)) {
                return 'INVALID_TOKEN';
            }  

            // Check if token is blacklisted using user ID and iat value
            if ($this->authenticationService->isTokenBlacklisted($payload['sub'], $payload['iat'])) {
                return 'BLACKLISTED_TOKEN';
            }

            return $payload;

        } catch (\Exception $e) {
            if($e instanceof ExpiredException) {
                return 'EXPIRED_TOKEN';
            }
            return 'INVALID_TOKEN';
        }
    }
    
    /**
     * Invalidate a token.
     *
     * @param string $token
     * @return bool
     */
    public function invalidateToken($token)
    {
        $cacheKey = 'user_token_' . $token;
        Helpers::forgetData($cacheKey);
        return true;
    }

    /**
     * Validate the payload structure.
     *
     * @param array $payload
     * @return bool
     */
    protected function validatePayload($payload)
    {
        $requiredFields = ['iss', 'aud', 'iat', 'exp', 'sub', 'user'];
        
        foreach ($requiredFields as $field) {
            if (!isset($payload[$field])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if token is expired.
     *
     * @param int $exp
     * @return bool
     */
    public function isTokenExpired($exp)
    {
        return $exp < time();
    }

    /**
     * Extract token from request.
     *
     * @param Request $request
     * @return string|null
     */
    public function extractToken($request)
    {
        $authHeader = $request->header('Authorization');
        if ($authHeader && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $matches[1];
        }

        $tokenHeader = $request->header('token');
        if ($tokenHeader) {
            return $tokenHeader;
        }

        return null;
    }

    public function extractRefreshToken($request)
    {
        $authHeader = $request->header('Refresh-Token');
        if ($authHeader && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $matches[1];
        }
        throw new \Exception('Refresh token not found');
    }
}