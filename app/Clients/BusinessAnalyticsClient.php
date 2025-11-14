<?php

namespace App\Clients;

use App\DTOs\BusinessAnalytics\GetBusinessAnalyticsDTO;
use App\DTOs\BusinessAnalytics\GetSinglePeriodMetricDTO;
use App\DTOs\BusinessAnalytics\GetStoreFeedbackDTO;
use App\Services\Graylog\Log;

class BusinessAnalyticsClient extends BaseHttpClient
{
    public function __construct()
    {
        parent::__construct();
        $this->baseUrl = config('services.business_analytics_service_url');
        // $this->baseUrl = 'http://127.0.0.1:5500';
    }

    public function getNetSales(GetBusinessAnalyticsDTO $dto): array
    {
        $params = [
            'store_id' => $dto->storeId,
            'search_periods' => $dto->searchPeriods,
        ];
        
        if ($dto->branchIds !== null && !empty($dto->branchIds)) {
            $params['branch_ids'] = $dto->branchIds;
        }

        $response = $this->request('POST', "/api/sales/net-sales", data: $params);
        return $response['data'] ?? [];
    }

    public function getTotalOrders(GetBusinessAnalyticsDTO $dto): array
    {
        $params = [
            'store_id' => $dto->storeId,
            'search_periods' => $dto->searchPeriods,
        ];
        
        if ($dto->branchIds !== null && !empty($dto->branchIds)) {
            $params['branch_ids'] = $dto->branchIds;
        }

        $response = $this->request('POST', "/api/orders/total-orders", data: $params);
        return $response['data'] ?? [];
    }

    public function getTotalCustomers(GetBusinessAnalyticsDTO $dto): array
    {
        $params = [
            'store_id' => $dto->storeId,
            'search_periods' => $dto->searchPeriods,
        ];
        
        if ($dto->branchIds !== null && !empty($dto->branchIds)) {
            $params['branch_ids'] = $dto->branchIds;
        }

        $response = $this->request('POST', "/api/orders/total-customers", data: $params);
        return $response['data'] ?? [];
    }

    public function getAvgTicketSize(GetBusinessAnalyticsDTO $dto): array
    {
        $params = [
            'store_id' => $dto->storeId,
            'search_periods' => $dto->searchPeriods,
        ];
        
        if ($dto->branchIds !== null && !empty($dto->branchIds)) {
            $params['branch_ids'] = $dto->branchIds;
        }

        $response = $this->request('POST', "/api/sales/avg-ticket-size", data: $params);
        return $response['data'] ?? [];
    }
    
    public function getSalesGraph(GetBusinessAnalyticsDTO $dto): array
    {
        $params = [
            'store_id' => $dto->storeId,
            'search_periods' => $dto->searchPeriods,
        ];
        
        if ($dto->branchIds !== null && !empty($dto->branchIds)) {
            $params['branch_ids'] = $dto->branchIds;
        }

        $response = $this->request('POST', "/api/sales/total-sales", data: $params);
        return $response['data'] ?? [];
    }

    public function getTopBranches(GetSinglePeriodMetricDTO $dto): array
    {
        $params = [
            'store_id' => $dto->storeId,
            'search_period' => $dto->searchPeriod,
            'limit' => $dto->limit,
        ];

        if ($dto->branchIds !== null && !empty($dto->branchIds)) {
            $params['branch_ids'] = $dto->branchIds;
        }

        $response = $this->request('POST', "/api/sales/top-branches", data: $params);
        if($response['status'] != 200){
            Log::error('Failed to get top branches', ['response' => $response]);
            throw new \Exception('Failed to get top branches');
        }
        return $response['data'] ?? [];
    }

    public function getMostSellingItems(GetSinglePeriodMetricDTO $dto): array
    {
        $params = [
            'store_id' => $dto->storeId,
            'search_period' => $dto->searchPeriod,
            'limit' => $dto->limit,
        ];

        if ($dto->branchIds !== null && !empty($dto->branchIds)) {
            $params['branch_ids'] = $dto->branchIds;
        }

        $response = $this->request('POST', "/api/orders/most-selling-items", data: $params);
        if($response['status'] != 200){
            Log::error('Failed to get most selling items', ['response' => $response]);
            throw new \Exception('Failed to get most selling items');
        }
        return $response['data'] ?? [];
    }

    public function getStoreFeedback(GetStoreFeedbackDTO $dto): array
    {
        $params = [
            'store_id' => $dto->storeId,
            'search_periods' => $dto->searchPeriods,
        ];
        
        if ($dto->branchIds !== null && !empty($dto->branchIds)) {
            $params['branch_ids'] = $dto->branchIds;
        }

        $response = $this->request('POST', "/api/reviews/feedback", data: $params);
        if($response['status'] != 200){
            Log::error('Failed to get store feedback', ['response' => $response]);
            throw new \Exception('Failed to get store feedback');
        }
        return $response['data'] ?? [];
    }
}