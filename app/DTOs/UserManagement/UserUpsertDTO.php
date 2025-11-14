<?php

namespace App\DTOs\UserManagement;

use App\DTOs\BaseDTO;

class UserUpsertDTO extends BaseDTO
{
    public function __construct(
        public readonly ?string $name,
        public readonly ?string $email,
        public readonly ?string $password,
        public readonly string $storeId,
        public readonly ?array $branchIds,
        public readonly ?string $countryCode,
        public readonly ?string $phoneNumber,
        public readonly ?bool $isPoc,
        public readonly ?string $role,
    ) {
    }

    public static function getAddValidationRules(): array
    {
        return [
            'name' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:6',
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => 'string',
            'country_code' => 'required|string',
            'phone_number' => 'required|string|regex:/^(0[0-9]{9,10})$/|min:10|max:11',
            'is_poc' => 'required|boolean',
            'role' => 'required|string',
        ];
    }

    public static function getEditValidationRules(): array
    {
        return [
            'name' => 'nullable|string',
            'email' => 'nullable|email',
            'password' => 'nullable|string|min:6',
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => 'string',
            'country_code' => 'nullable|string',
            'phone_number' => 'nullable|string|regex:/^(0[0-9]{9,10})$/|min:10|max:11',
            'is_poc' => 'nullable|boolean',
            'role' => 'nullable|string',
        ];
    }
} 