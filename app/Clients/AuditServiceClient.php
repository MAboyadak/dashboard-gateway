<?php

namespace App\Clients;

use App\DTOs\Audit\AuditEventDTO;
use App\DTOs\Audit\GetAuditEventsDTO;
use App\Services\Graylog\Log;
use Exception;

class AuditServiceClient extends BaseHttpClient
{
    public function __construct()
    {
        parent::__construct();
        // $this->baseUrl = config('services.audit_service_url');
        $this->baseUrl = 'http://localhost:5600';
    }

    /**
     * Send audit event to audit service
     */
    public function logEvent(AuditEventDTO $event): bool
    {
        try {
            if (!$event->isValid()) {
                Log::error('Invalid audit event data', [
                    'event' => $event->toArray(),
                    'validation_errors' => $event->validate()
                ]);
                return false;
            }

            $response = $this->request('POST', '/api/audit/logs', $event->toArray());
            
            if ($response['status'] >= 200 && $response['status'] < 300) {
                Log::debug('Audit event sent successfully', [
                    'resource_type' => $event->resourceType,
                    'action' => $event->action,
                    'resource_id' => $event->resourceId,
                ]);
                return true;
            }

            Log::warning('Audit service returned non-success status', [
                'status' => $response['status'],
                'response' => $response['data'],
                'event' => $event->toArray()
            ]);
            return false;

        } catch (Exception $e) {
            Log::error('Audit event request failed', [
                'event' => $event->toArray(),
                'error' => $e->getMessage(),
            ]);
            
            return false;
        }
    }

    /**
     * Get audit events with filtering and pagination
     */
    public function getAuditEvents(GetAuditEventsDTO $filters): array
    {
        try {
            $response = $this->request('GET', '/api/audit/logs', $filters->toArray());
            
            if ($response['status'] >= 200 && $response['status'] < 300) {
                return $response['data'] ?? [];
            }
            
            throw new Exception(
                'Failed to fetch audit events: HTTP ' . $response['status'] . 
                ' - ' . ($response['data']['message'] ?? 'Unknown error')
            );

        } catch (Exception $e) {
            Log::error('Failed to fetch audit events from audit service', [
                'filters' => $filters->toArray(),
                'error' => $e->getMessage()
            ]);
            
            throw new Exception('Unable to retrieve audit events: ' . $e->getMessage());
        }
    }
}