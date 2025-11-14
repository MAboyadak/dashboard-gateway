<?php

namespace App\Services;

use App\Clients\AuditServiceClient;
use App\DTOs\Audit\AuditEventDTO;
use App\DTOs\Audit\GetAuditEventsDTO;
use App\Transformers\AuditEventTransformer;
use App\Services\Graylog\Log;
use Exception;

class AuditService
{
    public function __construct(
        private AuditServiceClient $auditClient
    ) {}

    /**
     * Get audit events with filters and pagination
     */
    public function getAuditEvents(array $filters, array $userData): array
    {
        try {
            $dto = GetAuditEventsDTO::fromRequest($filters, $userData);
            
            $raw = $this->auditClient->getAuditEvents($dto);

            $logs = $raw['logs'] ?? ($raw['data'] ?? $raw ?? []);
            $pagination = $raw['pagination'] ?? [];

            $transformer = new AuditEventTransformer();
            $transformedLogs = [];
            foreach ($logs as $log) {
                $transformedLogs[] = $transformer->transform($log);
            }

            return [
                'logs' => $transformedLogs,
                'pagination' => $pagination,
            ];

        } catch (Exception $e) {
            Log::error('Failed to retrieve audit events', [
                'user_id' => $userData['id'] ?? 'unknown',
                'store_id' => $userData['store_id'] ?? 'unknown',
                'filters' => $filters,
                'error' => $e->getMessage()
            ]);
            
            throw new Exception('Unable to retrieve audit events. Please try again later.');
        }
    }

    /**
     * Get audit configuration
     */
    public function getAuditConfig(): array
    {
        $resources = config('audit.resources', []);
        
        $formattedResources = [];
        foreach ($resources as $key => $resource) {
            $formattedResources[] = [
                'key' => $key,
                'label' => $resource['label'],
                'ar_label' => $resource['ar_label'],
                'actions' => array_map('strtolower', $resource['actions'])
            ];
        }
        
        return $formattedResources;
    }

    /**
     * Create and send audit event
     */
    public function createAuditEvent(
        string $resourceType,
        string $action,
        string $resourceId,
        array $userData,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?array $metadata = null,
        ?string $screen = null,
        ?string $screenAr = null,
        ?string $section = null,
        ?string $sectionAr = null
    ): void {
        try {
            $event = new AuditEventDTO(
                actorId: $userData['id'],
                actorType: $userData['role'],
                actorName: $userData['name'],
                resourceType: $resourceType,
                resourceId: $resourceId,
                storeId: $userData['store_id'], // Store is mandatory
                branchIds: $userData['branch_ids'] ?? [], // Branch IDs are optional
                action: $action,
                oldValues: $oldValues,
                newValues: $newValues,
                metadata: $metadata ?? ['service' => 'dashboard'],
                screen: $screen,
                screenAr: $screenAr,
                section: $section,
                sectionAr: $sectionAr
            );

            $this->auditClient->logEvent($event);

        } catch (Exception $e) {
            // Never throw exceptions from audit logging to avoid disrupting main operations
            Log::error('Critical error in audit event creation', [
                'resource_type' => $resourceType,
                'action' => $action,
                'resource_id' => $resourceId,
                'actor_id' => $userData['id'] ?? 'unknown',
                'error' => $e->getMessage(),
            ]);
        }
    }
}