<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\AuthenticationService;
use App\Services\NotificationService;
use App\Services\UserManagementService;
use App\Services\PasswordResetService;
use App\DTOs\Auth\LoginRequestDTO;
use App\DTOs\Auth\SendEmailDTO;
use App\DTOs\Auth\ResetPasswordDTO;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use App\Helpers\Helpers;
use Exception;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function __construct(
        private AuthenticationService $authenticationService,
        private NotificationService $notificationService,
        private UserManagementService $userManagementService,
        private PasswordResetService $passwordResetService
    ) {
    }

    public function test(Request $request): JsonResponse
    {
        return response()->json(['message' => 'Hello, World!']);
    }

    public function login(Request $request): JsonResponse
    {
        try {
            $request->validate(LoginRequestDTO::getValidationRules());

            $loginData = LoginRequestDTO::fromArray($request->all());
            $data = $this->authenticationService->login($loginData);
            if (!$data) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication failed'
                ], 401);
            }

            return response()->json(['token' => $data['token'], 'refresh_token' => $data['refresh_token']], 200);

        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        } catch (Exception $e) {
            return $this->handleGeneralException($e, [
                'email' => $request->input('email')
            ]);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $accessToken = $request->bearerToken();
            $refreshToken = $request->input('refresh_token');
            if (!$accessToken || !$refreshToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access token or refresh token not provided'
                ], 401);
            }

            $result = $this->authenticationService->logout($accessToken, $refreshToken);
            if (!$result) {
                return response()->json([
                    'success' => false,
                    'message' => 'Logout failed'
                ], 500);
            }

            return response()->json([
                'message' => 'Logout successful'
            ], 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e);
        }
    }

    public function refresh(Request $request): JsonResponse
    {
        try {
            $refreshToken = $request->input('refresh_token');
            if (!$refreshToken) {
                return response()->json([
                    'message' => 'Refresh token not provided'
                ], 401);
            }

            $result = $this->authenticationService->refresh($refreshToken);
            if (!$result) {
                return response()->json([
                    'message' => 'Refresh failed'
                ], 500);
            }

            return response()->json([
                    'token' => $result
                ], 200);
        } catch (Exception $e) {
            return $this->handleGeneralException($e);
        }
    }

    public function requestNewPassword(Request $request): JsonResponse
    {
        try {
            $request->validate(SendEmailDTO::getValidationRules());

            $email = $request->input('email');
            
            // Check if user exists
            $user = $this->userManagementService->getUserByEmail($email);
            if (!$user || empty($user)) {
                Log::info('User not found', ['email' => $email]);
                // Security: return same message regardless of user existence
                return response()->json([
                    'success' => true,
                    'message' => 'If an account with that email exists, a password reset link has been sent.'
                ], 200);
            }

            // Generate reset token and store in Redis
            $userId = $user['id'];
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to process password reset request.'
                ], 500);
            }

            $tokenData = $this->passwordResetService->generateToken($email, (string)$userId);

            // Send notification with reset token
            $notificationPayload = SendEmailDTO::fromArray([
                'to' => $email,
                'subject' => 'Password Reset',
                'recipient_name' => $user['name'] ?? $user['user']['name'] ?? null,
                'template_type' => 'password_reset',
                'template_data' => [
                    'reset_password_url' => config('services.reset_password_url') . '?token=' . $tokenData['token'],
                ],
                'reference_id' => $userId
            ]);
            
            $this->notificationService->sendEmail($notificationPayload);
            
            return response()->json([
                'success' => true,
                'message' => 'If an account with that email exists, a password reset link has been sent.'
            ], 200);

        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        } catch (Exception $e) {
            return $this->handleGeneralException($e, [
                'email' => $request->input('email')
            ]);
        }
    }

    public function resetPassword(Request $request): JsonResponse
    {
        try {
            $request->validate(ResetPasswordDTO::getValidationRules());
            
            // Validate token from Redis cache
            $tokenData = $this->passwordResetService->validateToken($request->input('token'));
            
            if (!$tokenData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to reset password. The token may be invalid or expired.'
                ], 400);
            }

            // Extract user info from token data
            $userId = $tokenData['user_id'];
            $email = $tokenData['email'];

            // Call Auth service to reset the password
            $resetData = new ResetPasswordDTO($userId, $request->input('password'));
            $result = $this->authenticationService->resetPassword($resetData, $email);

            if (!$result || empty($result)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to reset password. Please try again.'
                ], 500);
            }

            // Invalidate the token after successful password reset (single-use)
            $this->passwordResetService->invalidateToken($request->input('token'));

            return response()->json([
                'success' => true,
                'message' => 'Password has been reset successfully.'
            ], 200);

        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        } catch (Exception $e) {
            return $this->handleGeneralException($e);
        }
    }
}
