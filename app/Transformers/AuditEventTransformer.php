<?php

namespace App\Transformers;

class AuditEventTransformer
{
    /**
     * Transform a single raw audit log to the dashboard response schema.
     */
    public function transform(array $log): array
    {
        $resourceType = (string) ($log['resource_type'] ?? '');
        $createdAt = (string) ($log['created_at'] ?? '');
        $actorType = (string) ($log['actor_type'] ?? '');
        $actionKey = strtoupper((string) ($log['action'] ?? ''));
        $actorName = $log['actor_name'];
        $metadata = $log['metadata'] ?? [];

        $resourcesConfig = config('audit.resources', []);
        $actionsConfig = config('audit.action_labels', []);

        $entityLabelEn = $resourcesConfig[$resourceType]['label'] ?? $resourceType;
        $entityLabelAr = $resourcesConfig[$resourceType]['ar_label'] ?? '';

        $actionEn = $actionsConfig[$actionKey]['en'] ?? strtolower($actionKey);
        $actionEnFormatted = $actionEn . ' in';
        $actionAr = $actionsConfig[$actionKey]['ar'] ?? $actionKey;
        $actionArFormatted = $actionAr . ' في';

        $changeEn = $this->composeChange($actionEnFormatted, $entityLabelEn);
        $changeAr = $this->composeChange($actionArFormatted, $entityLabelAr);

        $changes = [];
        if ($actionKey === 'UPDATE') {
            $oldValues = $log['old_values'] ?? [];
            $newValues = $log['new_values'] ?? [];
            $changes = $this->computeChanges($oldValues, $newValues);
        }

        return [
            'id' => (string) ($log['id'] ?? ''),
            'actor_name' => $actorName,
            'actor_role' => $actorType,
            'created_at' => $createdAt,
            'entity' => $resourceType,
            'ar_entity' => $entityLabelAr,
            'action' => $actionEn,
            'change' => $changeEn,
            'ar_change' => $changeAr,
            'changes' => $changes,
            'screen' => $log['screen'] ?? null,
            'screen_ar' => $log['screen_ar'] ?? null,
            'section' => $log['section'] ?? null,
            'section_ar' => $log['section_ar'] ?? null,
        ];
    }

    private function composeChange(string $action, string $entityLabel): string
    {
        $actionUc = $action === '' ? '' : mb_strtoupper(mb_substr($action, 0, 1)) . mb_substr($action, 1);
        if ($entityLabel === '') {
            return $actionUc;
        }
        return trim($actionUc . ' ' . $entityLabel);
    }

    /**
     * Compute field-level differences between old and new values for update actions.
     */
    private function computeChanges(array $oldValues, array $newValues): array
    {
        $allKeys = array_unique(array_merge(array_keys($oldValues), array_keys($newValues)));
        $sensitiveFields = config('audit.sensitive_fields', []);
        $changes = [];

        foreach ($allKeys as $key) {
            if (in_array($key, $sensitiveFields) || $key === 'created_at' || $key === 'updated_at') {
                continue;
            }

            $old = $oldValues[$key] ?? '';
            $new = $newValues[$key] ?? '';

            if ($old === $new) {
                continue;
            }

            $changes[] = [
                'field' => $key,
                'old' => $this->normalizeValue($old),
                'new' => $this->normalizeValue($new),
            ];
        }

        return $changes;
    }

    private function normalizeValue(mixed $value): mixed
    {
        if (is_bool($value) || is_null($value) || is_numeric($value) || is_string($value)) {
            return $value;
        }
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if (is_object($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return (string) $value;
    }
}


