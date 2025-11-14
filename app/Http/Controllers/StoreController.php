<?php

namespace App\Http\Controllers;

use App\Services\StoreService;
use App\Traits\ExceptionHandler;
use App\Helpers\Helpers;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class StoreController extends Controller
{
    use ExceptionHandler;

    public function __construct(
        private StoreService $storeService
    ) {
    }

    /**
     * Get store branches
     */
    public function getStoreBranches(Request $request, string $store_id): JsonResponse
    {
        try {
            $cacheKey = "store_branches_for_user_{$request->user_data['id']}_response_{$store_id}";
            $cacheDuration = 24*60;
            $userData = $request->user_data;
            // $branches = Helpers::rememberData($cacheKey, $cacheDuration, function () use ($store_id, $userData) {
                $branches = $this->storeService->getStoreBranches($store_id, $userData);
            // });
            
            return response()->json($branches, 200);
        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'manager_id' => $request->user_data['id'],
                'store_id' => $store_id
            ]);
        }
    }

    /**
     * Get comprehensive store data from both ordering and loyalty services
     * Caches the entire API response for optimal performance
     */
    public function getStoreData(Request $request, string $store_id): JsonResponse
    {
        try {
            $cacheKey = "store_data_response_{$store_id}";
            $cacheDuration = 24*60;
            
            // $storeData = Helpers::rememberData($cacheKey, $cacheDuration, function () use ($store_id) {
                $storeData = $this->storeService->getStoreData($store_id);
            // });

            return response()->json($storeData, 200);
        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'manager_id' => $request->user_data['id'],
                'store_id' => $store_id
            ]);
        }
    }
}
