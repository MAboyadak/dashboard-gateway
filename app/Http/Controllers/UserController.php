<?php

namespace App\Http\Controllers;

use App\DTOs\UserManagement\GetUsersDTO;
use App\Http\Controllers\Controller;
use App\Services\UserManagementService;
use App\Services\JWTService;
use App\Traits\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;
use App\Helpers\Helpers;
use App\DTOs\UserManagement\UserUpsertDTO;
use Illuminate\Validation\ValidationException;
use App\Events\UserCreated;
use App\Events\UserUpdated;
use App\Events\UserDeleted;

class UserController extends Controller
{
    use ExceptionHandler;

    public function __construct(
        private UserManagementService $userManagementService,
        private JWTService $jwtService
    ) {
    }

    /**
     * Get user data with permissions
     */
    public function getUserData(Request $request): JsonResponse
    {
        try {
            $userData = $request->user_data;
            $permissions = $this->userManagementService->getRolePermissions($userData['role']);

            $userData['permissions'] = $permissions;

            return response()->json($userData, 200);

        } catch (Exception $e) {
            return $this->handleGeneralException($e, [
                'user_id' => $userData['user']['id'] ?? 'unknown'
            ]);
        }
    }

    public function getUsers(Request $request): JsonResponse
    {
        try {
            $storeId = $request->user_data['store_id'];
            $branchIds = $request->user_data['branch_ids'] ?? [];
            $role = $request->query('role') ?? null;
            $page = $request->query('page') ?? 0;
            $limit = $request->query('limit') ?? 10;
            $search = $request->query('search') ?? null;

            $getUsersDTO = new GetUsersDTO(
                storeId: $storeId,
                branchIds: $branchIds,
                role: $role,
                page: $page,
                limit: $limit,
                search: $search
            );
            $users = $this->userManagementService->getUsers($getUsersDTO);
            return response()->json($users, 200);
        } catch (Exception $e) {
            return $this->handleGeneralException($e, [
                'user_id' => $request->user_data['id']
            ]);
        }
    }

    public function addUser(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(UserUpsertDTO::getAddValidationRules());

            $dto = new UserUpsertDTO(
                name: $validated['name'],
                email: $validated['email'],
                password: $validated['password'],
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? [],
                countryCode: $validated['country_code'],
                phoneNumber: $validated['phone_number'],
                isPoc: $validated['is_poc'],
                role: $validated['role'],
            );

        $user = $this->userManagementService->addUser($dto);
        
        event(new UserCreated($user, $request->user_data, Helpers::getRequestContext()));
        
        return response()->json($user, 201);
        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'manager_id' => $request->user_data['id'],
                'requested_email' => $request->input('email')
            ]);
        }
    }

    public function editUser(Request $request, string $user_id): JsonResponse
    {
        try {
            // Get old user data for audit trail
            $oldUser = $this->userManagementService->getUserDetails($user_id, $request->user_data['role']);
            
            $validated = $request->validate(UserUpsertDTO::getEditValidationRules());

            $dto = new UserUpsertDTO(
                name: $validated['name'] ?? null,
                email: $validated['email'] ?? null,
                password: $validated['password'] ?? null,
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? null,
                countryCode: $validated['country_code'] ?? null,
                phoneNumber: $validated['phone_number'] ?? null,
                isPoc: $validated['is_poc'] ?? null,
                role: $validated['role'] ?? null,
            );

            $user = $this->userManagementService->editUser($user_id, $dto);
            
            event(new UserUpdated($user, $oldUser['user'], $request->user_data, Helpers::getRequestContext()));
            
            return response()->json($user, 200);
        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'manager_id' => $request->user_data['id'],
                'edited_user_id' => $user_id,
                'requested_email' => $request->input('email')
            ]);
        }
    }

    public function deleteUser(Request $request, string $user_id): JsonResponse
    {
        try {
            // Get user data before deletion for audit trail
            $deletedUserData = $this->userManagementService->getUserDetails($user_id, $request->user_data['role']);
            
            $this->userManagementService->deleteUser($user_id);
            
            event(new UserDeleted($user_id, $deletedUserData['user'], $request->user_data, Helpers::getRequestContext()));
            
            return response()->json([], 204);
        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'manager_id' => $request->user_data['id'],
                'deleted_user_id' => $user_id
            ]);
        }
    }

    public function getUserDetails(Request $request, string $user_id): JsonResponse
    {
        try {
            $currentUserRole = $request->user_data['role'];
            $userDetails = $this->userManagementService->getUserDetails($user_id, $currentUserRole);
            $userDetails = Helpers::toSnakeCaseArray($userDetails);
            return response()->json($userDetails, 200);
        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'manager_id' => $request->user_data['id'],
                'requested_user_id' => $user_id
            ]);
        }
    }

} 