<?php

namespace App\DTOs\Audit;

use App\DTOs\BaseDTO;
use Carbon\Carbon;

class GetAuditEventsDTO extends BaseDTO
{
    public function __construct(
        public string $storeId,
        public ?array $branchIds,
        public string $fromDate,
        public string $toDate,
        public ?string $resourceType = null,
        public ?string $action = null,
        public ?string $actorId = null,
        public ?string $search = null,
        public int $page = 0,
        public int $limit = 20
    ) {
        // Ensure limit is within acceptable bounds
        $this->limit = max(1, min($limit, 100));
        $this->page = max(0, $page);
    }

    public function toArray(): array
    {
        return array_filter([
            'store_id' => $this->storeId,
            'branch_ids' => $this->branchIds,
            'start_date' => $this->fromDate,
            'end_date' => $this->toDate,
            'resource_type' => $this->resourceType,
            'action' => $this->action,
            'actor_id' => $this->actorId,
            'search' => $this->search,
            'page' => $this->page,
            'limit' => $this->limit,
        ], function ($value) {
            return $value !== null && $value !== '';
        });
    }

    /**
     * Get validation rules for the request
     */
    public static function getValidationRules(): array
    {
        return [
            'start_date' => 'required|numeric',
            'end_date' => 'required|numeric|gt:start_date',
            'resource_type' => 'nullable|string|in:' . implode(',', array_keys(config('audit.resources', []))),
            'action' => 'nullable|string',
            'actor_id' => 'nullable|string|uuid',
            'search' => 'nullable|string|max:255',
            'page' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:15',
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => 'string|uuid',
        ];
    }

    /**
     * Create DTO from request data with timestamp -> datetime conversion
     */
    public static function fromRequest(array $data, array $userData): self
    {
        return new self(
            storeId: $userData['store_id'],
            branchIds: $data['branch_ids'] ?? $userData['branch_ids'] ?? [],
            fromDate: self::formatTimestampToDatetime($data['start_date']),
            toDate: self::formatTimestampToDatetime($data['end_date']),
            resourceType: $data['resource_type'] ?? null,
            action: $data['action'] ?? null,
            actorId: $data['actor_id'] ?? null,
            search: $data['search'] ?? null,
            page: (int)($data['page'] ?? 0),
            limit: (int)($data['limit'] ?? 10)
        );
    }

    /**
     * Get offset for database queries
     */
    public function getOffset(): int
    {
        return $this->page * $this->limit;
    }

    /**
     * Normalize a unix timestamp (seconds or ms) to "Y-m-d H:i:s".
     */
    private static function formatTimestampToDatetime(int|string $timestamp): string
    {
        $ts = (int) $timestamp;
        // If looks like milliseconds, convert to seconds
        if ($ts > 9999999999) {
            $ts = (int) floor($ts / 1000);
        }
        return Carbon::createFromTimestamp($ts)->format('Y-m-d H:i:s');
    }
}