<?php

namespace App\Services;

use App\Clients\UserManagementClient;
use App\DTOs\UserManagement\GetUsersDTO;
use App\DTOs\UserManagement\UserUpsertDTO;
use App\Helpers\Helpers;
use App\DTOs\Auth\SendEmailDTO;
use App\Services\NotificationService;
use App\Services\AuthenticationService;

class UserManagementService
{
    public function __construct(
        private UserManagementClient $userManagementClient,
        private NotificationService $notificationService,
        private AuthenticationService $authenticationService
    ) {
    }

    public function getRolePermissions(string $role): array
    {
        $permissions = Helpers::rememberData(
            "user_permissions_{$role}",
            24 * 60,
            function () use ($role) {
                return $this->userManagementClient->getRolePermissions($role);
            }
        );
        return $permissions;
    }

    public function getUsers(GetUsersDTO $getUsersDTO): array
    {
        return $this->userManagementClient->getUsers($getUsersDTO);
    }

    public function addUser(UserUpsertDTO $userUpsertDTO): array
    {
        $response = $this->userManagementClient->addUser($userUpsertDTO);
        if(!$response) {
            throw new \Exception('Failed to add user');
        }
        $sendEmailDTO = SendEmailDTO::fromArray([
            'to' => $userUpsertDTO->email,
            'subject' => 'Welcome to Our Dashboard 🎉',
            'message' => '
                <p>Your dashboard account is ready!
                🔑 Password: <strong>'.$userUpsertDTO->password.'</strong></p>
                <p>You can login from here:</p>
                <a href="'.config('services.dashboard_url').'/login" target="_blank" style="color:#1a73e8; text-decoration:none;">'.config('services.dashboard_url').'/login</a>
            ',
            'recipient_name' => $userUpsertDTO->name ?? '',
            'reference_id' => $response['id'],
        ]);
        $this->notificationService->sendEmail($sendEmailDTO);
        return $response;
    }

    public function editUser(string $userId, UserUpsertDTO $userUpsertDTO): array
    {
        $response = $this->userManagementClient->editUser($userId, $userUpsertDTO);
        if(!$response) {
            throw new \Exception('Failed to edit user');
        }
        $sendEmailDTO = SendEmailDTO::fromArray([
            'to' => $userUpsertDTO->email,
            'subject' => 'User Updated',
            'message' => '
                <p>Your account details have been updated successfully.</p>
            ',
            'recipient_name' => $userUpsertDTO->name ?? '',
            'reference_id' => $userId,
        ]);

        $this->notificationService->sendEmail($sendEmailDTO);

        $this->authenticationService->blacklistUserToken($userId);
        return $response;
    }

    public function deleteUser(string $userId): bool
    {
        $response = $this->userManagementClient->deleteUser($userId);
        if(!$response) {
            throw new \Exception('Failed to delete user');
        }

        $this->authenticationService->blacklistUserToken($userId);
        return $response;
    }

    public function getUserDetails(string $userId, string $currentUserRole): array
    {
        $response = $this->userManagementClient->getUserDetails($userId, $currentUserRole);
        if(!$response) {
            throw new \Exception('Failed to get user details');
        }
        $response['permissions'] = $this->getRolePermissions($response['user']['role']);
        return $response;
    }

    public function getUserByEmail(string $email): array
    {
        return $this->userManagementClient->getUserByEmail($email);
    }

}