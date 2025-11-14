<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\JWTService;
use App\Services\Graylog\Log;
use App\Services\UserManagementService;

class JWTAuth
{
    public function __construct(
        private JWTService $jwtService,
        private UserManagementService $userManagementService
    ){}

    public function handle(Request $request, Closure $next, ?string $permission = null)
    {
        $token = $this->jwtService->extractToken($request);

        if (!$token) {
            Log::info('JWT authentication failed - no token provided', [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->json([
                'error' => 'Authentication required',
                'message' => 'No valid token provided'
            ], 401);
        }

        $result = $this->jwtService->validateToken($token);

        if (is_string($result)) {
            Log::info('JWT authentication failed - ' . strtolower(str_replace('_', ' ', $result)), [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'token' => substr($token, 0, 20) . '...',
            ]);

            return response()->json([
                'error' => 'Authentication failed',
                'message' => $result
            ], 401);
        }
        
        if ($permission) {
            $userPermissions = $this->userManagementService->getRolePermissions($result['user']['role']);
            if (!in_array($permission, $userPermissions)) {
                return response()->json([
                    'error' => 'Unauthorized',
                    'message' => "You lack permission: $permission"
                ], 403);
            }
        }

        $request->merge([
            'user_id' => $result['sub'],
            'user_data' => $result['user']
        ]);

        return $next($request);
    }
}
