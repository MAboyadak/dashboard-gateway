<?php

namespace App\DTOs\Audit;

use App\DTOs\BaseDTO;
use Carbon\Carbon;

class AuditEventDTO extends BaseDTO
{
    public function __construct(
        public string $actorId,
        public string $actorType,
        public string $actorName,
        public string $resourceType,
        public string $resourceId,
        public string $storeId,
        public ?array $branchIds,
        public string $action,
        public ?array $oldValues = null,
        public ?array $newValues = null,
        public ?array $metadata = null,
        public ?string $createdAt = null,
        public ?string $screen = null,
        public ?string $screenAr = null,
        public ?string $section = null,
        public ?string $sectionAr = null,
    ) {
        $this->createdAt = $createdAt ?? Carbon::now()->toISOString();
    }

    public function toArray(): array
    {
        return [
            'actor_id' => $this->actorId,
            'actor_type' => $this->actorType,
            'actor_name' => $this->actorName,
            'resource_type' => $this->resourceType,
            'resource_id' => $this->resourceId,
            'store_id' => $this->storeId,
            'branch_ids' => $this->branchIds,
            'action' => $this->action,
            'old_values' => $this->sanitizeData($this->oldValues),
            'new_values' => $this->sanitizeData($this->newValues),
            'metadata' => $this->metadata,
            'created_at' => $this->createdAt,
            'screen' => $this->screen,
            'screen_ar' => $this->screenAr,
            'section' => $this->section,
            'section_ar' => $this->sectionAr,
        ];
    }

    /**
     * Remove sensitive fields from data
     */
    private function sanitizeData(?array $data): ?array
    {
        if (!$data) {
            return null;
        }

        $sensitiveFields = config('audit.sensitive_fields', []);
        $sanitized = $data;

        foreach ($sensitiveFields as $field) {
            if (isset($sanitized[$field])) {
                $sanitized[$field] = '[REDACTED]';
            }
        }

        return $sanitized;
    }

    /**
     * Validate the audit event data
     */
    public function validate(): array
    {
        $errors = [];

        if (empty($this->actorId)) {
            $errors[] = 'Actor ID is required';
        }

        if (empty($this->resourceType)) {
            $errors[] = 'Resource type is required';
        }

        if (empty($this->resourceId)) {
            $errors[] = 'Resource ID is required';
        }

        if (empty($this->storeId)) {
            $errors[] = 'Store ID is required';
        }

        if (empty($this->action)) {
            $errors[] = 'Action is required';
        }

        // Validate resource type exists in config
        $resources = config('audit.resources', []);
        if (!array_key_exists($this->resourceType, $resources)) {
            $errors[] = "Invalid resource type: {$this->resourceType}";
        }

        // Validate action exists for resource type
        if (isset($resources[$this->resourceType]['actions']) && 
            !in_array($this->action, $resources[$this->resourceType]['actions'])) {
            $errors[] = "Invalid action '{$this->action}' for resource type '{$this->resourceType}'";
        }

        return $errors;
    }

    /**
     * Check if the audit event is valid
     */
    public function isValid(): bool
    {
        return empty($this->validate());
    }
}