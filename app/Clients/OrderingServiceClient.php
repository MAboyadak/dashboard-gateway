<?php

namespace App\Clients;

class OrderingServiceClient extends BaseHttpClient
{
    public function __construct()
    {
        parent::__construct();
        $this->baseUrl = config('services.ordering_service_url');
        // $this->baseUrl = 'http://127.0.0.1:8002';
    }

    /**
     * Get store data from the ordering service
     * @param string $storeId
     * @return array
     */
    public function getStoreData(string $storeId): array
    {
        $response = $this->request('GET', "/api/sibling-server/store/filter", ['stores_id'=>[$storeId]]);
        return $response['data'] ?? [];
    }

    public function getStoreBranches(string $storeId): array
    {
        $response = $this->request('GET', "/api/dashboard/store/{$storeId}/branches");
        return $response['data'] ?? [];
    }
}
