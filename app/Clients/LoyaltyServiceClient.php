<?php

namespace App\Clients;

class LoyaltyServiceClient extends BaseHttpClient
{
    public function __construct()
    {
        parent::__construct();
        $this->baseUrl = config('services.base_service_url');
        // $this->baseUrl = 'http://127.0.0.1:8001';
    }

    public function getStoreBranches(string $storeId): array
    {
        $response = $this->request('GET', "/api/dashboard/store/{$storeId}/branches");
        return $response['data'] ?? [];
    }

    public function getStoreData(string $storeId): array
    {
        $response = $this->request('GET', "/api/dashboard/store/{$storeId}");
        return $response['data'] ?? [];
    }
}
