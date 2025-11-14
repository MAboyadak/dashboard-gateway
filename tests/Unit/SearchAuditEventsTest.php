<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\DTOs\Audit\GetAuditEventsDTO;
use Carbon\Carbon;

class SearchAuditEventsTest extends TestCase
{
    /**
     * Test that search parameter is properly included in DTO
     */
    public function test_search_parameter_included_in_dto()
    {
        $userData = [
            'store_id' => 'test-store-123',
            'branch_ids' => ['branch-1', 'branch-2']
        ];

        $requestData = [
            'start_date' => Carbon::now()->subDays(7)->timestamp,
            'end_date' => Carbon::now()->timestamp,
            'search' => 'user login',
            'resource_type' => 'user',
            'action' => 'login',
            'page' => 0,
            'limit' => 10
        ];

        $dto = GetAuditEventsDTO::fromRequest($requestData, $userData);

        $this->assertEquals('user login', $dto->search);
        $this->assertEquals('user', $dto->resourceType);
        $this->assertEquals('login', $dto->action);
    }

    /**
     * Test that search parameter is included in toArray output
     */
    public function test_search_parameter_included_in_array_output()
    {
        $dto = new GetAuditEventsDTO(
            storeId: 'test-store-123',
            branchIds: ['branch-1'],
            fromDate: '2024-01-01 00:00:00',
            toDate: '2024-01-02 00:00:00',
            search: 'test search query'
        );

        $array = $dto->toArray();

        $this->assertArrayHasKey('search', $array);
        $this->assertEquals('test search query', $array['search']);
    }

    /**
     * Test that null search parameter is filtered out
     */
    public function test_null_search_parameter_filtered_out()
    {
        $dto = new GetAuditEventsDTO(
            storeId: 'test-store-123',
            branchIds: ['branch-1'],
            fromDate: '2024-01-01 00:00:00',
            toDate: '2024-01-02 00:00:00',
            search: null
        );

        $array = $dto->toArray();

        $this->assertArrayNotHasKey('search', $array);
    }

    /**
     * Test search validation rules
     */
    public function test_search_validation_rules()
    {
        $rules = GetAuditEventsDTO::getValidationRules();

        $this->assertArrayHasKey('search', $rules);
        $this->assertEquals('nullable|string|max:255', $rules['search']);
    }
}
