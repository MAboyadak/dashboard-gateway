<?php

namespace App\DTOs\Auth;

use App\DTOs\BaseDTO;

class ResetPasswordDTO extends BaseDTO
{
    public function __construct(
        public readonly string $userId,
        public readonly string $newPassword
    ) {
    }

    public static function getValidationRules(): array
    {
        return [
            'token' => 'required|string',
            'password' => 'required|string|min:6|confirmed'
        ];
    }
}

