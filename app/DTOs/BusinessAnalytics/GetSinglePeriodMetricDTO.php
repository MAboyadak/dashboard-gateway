<?php

namespace App\DTOs\BusinessAnalytics;

use App\DTOs\BaseDTO;

class GetSinglePeriodMetricDTO extends BaseDTO
{
	public function __construct(
		public readonly string $storeId,
		public readonly array $searchPeriod,
		public readonly int $limit = 5,
		public readonly array $branchIds = [],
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


