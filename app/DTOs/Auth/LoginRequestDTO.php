<?php

namespace App\DTOs\Auth;

use App\DTOs\BaseDTO;

class LoginRequestDTO extends BaseDTO
{
    public function __construct(
        public readonly string $email,
        public readonly string $password
    ) {
    }

    public static function getValidationRules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|string|min:6'
        ];
    }
} 