<?php

namespace App\Listeners;

use App\Events\UserCreated;
use App\Events\UserUpdated;
use App\Events\UserDeleted;
use App\Contracts\AuditableEventInterface;
use App\Services\AuditService;
use Illuminate\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Services\Graylog\Log;
use Exception;

class UserAuditEventsSubscriber implements ShouldQueue
{

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(
            UserCreated::class,
            [UserAuditEventsSubscriber::class, 'handle']
        );

        $events->listen(
            UserUpdated::class,
            [UserAuditEventsSubscriber::class, 'handle']
        );

        $events->listen(
            UserDeleted::class,
            [UserAuditEventsSubscriber::class, 'handle']
        );
    }

    /**
     * Generic handler for all auditable events.
     */
    public function handle(AuditableEventInterface $event): void
    {
        try {
            Log::info('Handling audit event', [
                'event_type' => get_class($event),
                'event_data' => $event->getActorData()
            ]);
            $auditService = app(AuditService::class);

            $oldValues = $this->sanitizeData($event->getOldValues());
            $newValues = $this->sanitizeData($event->getNewValues());

            $auditService->createAuditEvent(
                resourceType: $event->getResourceType(),
                action: $event->getAction(),
                resourceId: $event->getResourceId(),
                userData: $event->getActorData(),
                oldValues: $oldValues,
                newValues: $newValues,
                metadata: $event->getMetadata(),
                screen: $event->getScreen(),
                screenAr: $event->getScreenAr(),
                section: $event->getSection(),
                sectionAr: $event->getSectionAr(),
            );

        } catch (Exception $e) {
            Log::error('Failed to log audit event', [
                'resource_type' => $event->getResourceType(),
                'action' => $event->getAction(),
                'resource_id' => $event->getResourceId(),
                'actor_id' => $event->getActorData()['id'] ?? 'unknown',
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Remove sensitive data from user data.
     */
    private function sanitizeData(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $sensitiveFields = config('audit.sensitive_fields', []);
        $sanitized = $data;

        foreach ($sensitiveFields as $field) {
            if (array_key_exists($field, $sanitized)) {
                $sanitized[$field] = '[REDACTED]';
            }
        }

        return $sanitized;
    }
    
    /**
     * Handle a job failure.
     */
    public function failed($event, $exception): void
    {
        Log::error('User audit event listener job failed permanently', [
            'event_type' => get_class($event),
            'exception' => $exception->getMessage(),
            'event_data' => [
                'user_id' => $event->user['id'] ?? $event->userId ?? 'unknown',
                'actor_id' => $event->actorData['id'] ?? 'unknown',
            ]
        ]);
    }
}
