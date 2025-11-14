<?php

namespace App\DTOs\UserManagement;

use App\DTOs\BaseDTO;

class GetUsersDTO extends BaseDTO
{
    public function __construct(
        public readonly string $storeId,
        public readonly array $branchIds = [],
        public readonly ?string $role,
        public readonly ?int $page,
        public readonly ?int $limit,
        public readonly ?string $search,
    ) {
    }
} 