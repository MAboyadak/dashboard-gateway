<?php

namespace App\Services;

use App\Clients\OrderingServiceClient;
use App\Clients\LoyaltyServiceClient;
use App\Services\Graylog\Log;
use Exception;

class StoreService
{
    public function __construct(
        private OrderingServiceClient $orderingServiceClient,
        private LoyaltyServiceClient $loyaltyServiceClient
    ) {
    }

    /**
     * Get store branches with role-based filtering
     * @param string $storeId
     * @param array $userData
     * @return array
     * @throws Exception
     */
    public function getStoreBranches(string $storeId, array $userData): array
    {
        try {
            $branches = $this->loyaltyServiceClient->getStoreBranches($storeId);
            $role = $userData['role'] ?? null;
            $userBranchIds = $userData['branch_ids'] ?? [];

            // Filter branches for branch managers
            if ($role === 'branch_manager' && !empty($userBranchIds)) {
                $branches = array_filter($branches, function ($branch) use ($userBranchIds) {
                    return in_array($branch['id'], $userBranchIds);
                });
                $branches = array_values($branches);
            }

            return $branches;
        } catch (Exception $e) {
            Log::error('Failed to get store branches', [
                'store_id' => $storeId,
                'user_id' => $userData['id'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get comprehensive store data from both ordering and loyalty services
     * @param string $storeId
     * @return array
     * @throws Exception
     */
    public function getStoreData(string $storeId): array
    {
        try {
            $orderingStoreData = $this->orderingServiceClient->getStoreData($storeId);
            $loyaltyStoreData = $this->loyaltyServiceClient->getStoreData($storeId);
            return array_merge($orderingStoreData[0] ?? [], $loyaltyStoreData['store'] ?? []);
        } catch (Exception $e) {
            Log::error('Failed to get store data', [
                'store_id' => $storeId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
