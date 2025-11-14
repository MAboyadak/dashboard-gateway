<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use App\Traits\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Exception;
use App\DTOs\Audit\GetAuditEventsDTO;

class AuditController extends Controller
{
    use ExceptionHandler;

    public function __construct(
        private AuditService $auditService
    ) {}

    /**
     * Get audit events with filtering and pagination
     */
    public function getAuditEvents(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetAuditEventsDTO::getValidationRules());

            $events = $this->auditService->getAuditEvents($validated, $request->user_data);
            
            return response()->json($events, 200);

        } catch (ValidationException $e) {
            return $this->handleValidationException($e);
        } catch (Exception $e) {
            return $this->handleGeneralException($e, [
                'user_id' => $request->user_data['id'] ?? 'unknown',
                'store_id' => $request->user_data['store_id'] ?? 'unknown',
                'filters' => $request->all()
            ]);
        }
    }

    /**
     * Get audit resource types
     */
    public function getAuditResourceTypes(Request $request): JsonResponse
    {
        try {
            $config = $this->auditService->getAuditConfig();
            return response()->json($config, 200);

        } catch (Exception $e) {
            return $this->handleGeneralException($e, [
                'user_id' => $request->user_data['id'] ?? 'unknown'
            ]);
        }
    }
}