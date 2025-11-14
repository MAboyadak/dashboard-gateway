<?php

namespace App\DTOs\BusinessAnalytics;

use App\DTOs\BaseDTO;

class GetBusinessAnalyticsDTO extends BaseDTO
{
    public function __construct(
        public readonly string $storeId,
        public readonly array $branchIds = [],
        public readonly array $searchPeriods,
        public readonly int $startDate,
        public readonly int $endDate,
    ) {
    }

    public static function getValidationRules(): array
    {
        return [
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => 'string',
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric|gt:start_date',
        ];
    }
}