<?php

namespace App\Services;

use App\Clients\BusinessAnalyticsClient;
use App\DTOs\BusinessAnalytics\GetBusinessAnalyticsDTO;
use App\DTOs\BusinessAnalytics\GetSinglePeriodMetricDTO;
use App\DTOs\BusinessAnalytics\GetStoreFeedbackDTO;

class BusinessAnalyticsService
{
    public function __construct(
        private BusinessAnalyticsClient $businessAnalyticsClient
    ) {
    }

    public function getNetSales(GetBusinessAnalyticsDTO $dto): array
    {
        $response = $this->businessAnalyticsClient->getNetSales($dto);
        if (!$response) {
            throw new \Exception('Failed to get net sales');
        }
        return $this->formatAnalyticsResponse($response);
    }

    public function getTotalOrders(GetBusinessAnalyticsDTO $dto): array
    {
        $response = $this->businessAnalyticsClient->getTotalOrders($dto);
        if (!$response) {
            throw new \Exception('Failed to get total orders');
        }
        return $this->formatAnalyticsResponse($response);
    }

    public function getTotalCustomers(GetBusinessAnalyticsDTO $dto): array
    {
        $response = $this->businessAnalyticsClient->getTotalCustomers($dto);
        if (!$response) {
            throw new \Exception('Failed to get total customers');
        }
        return $this->formatAnalyticsResponse($response);
    }

    public function getAvgTicketSize(GetBusinessAnalyticsDTO $dto): array
    {
        $response = $this->businessAnalyticsClient->getAvgTicketSize($dto);
        if (!$response) {
            throw new \Exception('Failed to get average ticket size');
        }
        return $this->formatAnalyticsResponse($response);
    }

    public function getSalesGraph(GetBusinessAnalyticsDTO $dto): array
    {
        // Get the sales data from the client
        $response = $this->businessAnalyticsClient->getSalesGraph($dto);
        if (!$response) {
            throw new \Exception('Failed to get sales graph data');
        }
        
        $currentPeriodData = [];
        $previousPeriodData = [];

        // Get comparison dates to determine which intervals are current vs previous
        $comparisonDates = \App\Helpers\TimestampFilterParser::detectNextComparisonDates(
            $dto->startDate, 
            $dto->endDate
        );
        $comparisonStartTimestamp = $comparisonDates[0];
        $comparisonEndTimestamp = $comparisonDates[1];

        foreach ($response as $item) {
            $row = [
                'start_date' => $item['start_date'] * 1000,
                'end_date' => $item['end_date'] * 1000,
                'value' => $item['value'] ?? 0,
            ];
            
            // Determine if this interval is current or previous based on timestamps
            if ($row['start_date'] >= $dto->startDate && $row['end_date'] <= $dto->endDate) {
                // Current period: interval falls within the requested date range
                $currentPeriodData[] = $row;
            } elseif ($row['start_date'] >= $comparisonStartTimestamp && $row['end_date'] <= $comparisonEndTimestamp) {
                // Previous period: interval falls within the comparison date range
                $previousPeriodData[] = $row;
            }
            // Note: Any intervals outside both ranges are ignored
        }

        // Sort both arrays by start_date
        usort($currentPeriodData, function($a, $b) {
            return $a['start_date'] <=> $b['start_date'];
        });
        
        usort($previousPeriodData, function($a, $b) {
            return $a['start_date'] <=> $b['start_date'];
        });

        return [
            'current' => $currentPeriodData,
            'previous' => $previousPeriodData,
        ];
    }

    public function getOrdersGraph(GetBusinessAnalyticsDTO $dto): array
    {
        $response = $this->businessAnalyticsClient->getTotalOrders($dto);
        if (!$response) {
            throw new \Exception('Failed to get orders graph data');
        }

        $currentPeriodData = [];
        $previousPeriodData = [];

        $comparisonDates = \App\Helpers\TimestampFilterParser::detectNextComparisonDates(
            $dto->startDate,
            $dto->endDate
        );
        $comparisonStartTimestamp = $comparisonDates[0];
        $comparisonEndTimestamp = $comparisonDates[1];

        foreach ($response as $item) {
            $row = [
                'start_date' => $item['start_date'] * 1000,
                'end_date' => $item['end_date'] * 1000,
                'value' => $item['value'] ?? 0,
            ];

            if ($row['start_date'] >= $dto->startDate && $row['end_date'] <= $dto->endDate) {
                $currentPeriodData[] = $row;
            } elseif ($row['start_date'] >= $comparisonStartTimestamp && $row['end_date'] <= $comparisonEndTimestamp) {
                $previousPeriodData[] = $row;
            }
        }

        usort($currentPeriodData, function($a, $b) {
            return $a['start_date'] <=> $b['start_date'];
        });

        usort($previousPeriodData, function($a, $b) {
            return $a['start_date'] <=> $b['start_date'];
        });

        return [
            'current' => $currentPeriodData,
            'previous' => $previousPeriodData,
        ];
    }

    public function getTopBranches(GetSinglePeriodMetricDTO $dto): array
    {
        $response = $this->businessAnalyticsClient->getTopBranches($dto);
        if(empty($response)){
            return [];
        }
        // Expecting array of branches with keys: branch_id, branch_name, branch_name_ar, total_sales, total_orders
        // Ensure sorting by sales desc and map response shape
        usort($response, function ($a, $b) {
            return ($b['total_sales'] ?? 0) <=> ($a['total_sales'] ?? 0);
        });

        return array_map(function ($item) {
            return [
                'id' => $item['branch_id'] ?? null,
                'en_name' => $item['branch_name'] ?? '',
                'ar_name' => $item['branch_name_ar'] ?? '',
                'total_sales' => (float) ($item['total_sales'] ?? 0),
                'total_orders' => (int) ($item['total_orders'] ?? 0),
            ];
        }, $response);
    }

    public function getMostSellingItems(GetSinglePeriodMetricDTO $dto): array
    {
        $response = $this->businessAnalyticsClient->getMostSellingItems($dto);
        if(empty($response)){
            return [];
        }
        // Expecting array of items with keys: item_id, item_name, item_name_ar, total_orders
        // Sort by orders count descending
        usort($response, function ($a, $b) {
            return ($b['total_orders'] ?? 0) <=> ($a['total_orders'] ?? 0);
        });

        return array_map(function ($item) {
            return [
                'id' => $item['item_id'] ?? null,
                'en_name' => $item['item_name'] ?? '',
                'ar_name' => $item['item_name_ar'] ?? '',
                'total_orders' => (int) ($item['total_orders'] ?? 0),
            ];
        }, $response);
    }

    /**
     * Generic method to format analytics response data
     * 
     * @param array $data The analytics data array
     * @return array Formatted response with total_values, growth_rate, and avg_of_previous_values
     */
    private function formatAnalyticsResponse(array $data): array
    {
        $totalValues = array_map(function ($item) {
            return [
                'start_date' => $item['start_date'] * 1000,
                'end_date'   => $item['end_date'] * 1000,
                'value'      => $item['value'],
            ];
        }, $data);

        // Handle growth & average
        if(count($data) == 1){  // Only one value — no growth/average calculation
            return [
                'total_values' => $totalValues,
                'growth_rate' => 0,
                'avg_of_previous_values' => 0,
            ];
        }
        
        // Exclude the first (current) value to get previous values
        $previousValues = array_column(array_slice($data, 1), 'value');
        $avgPrevious = array_sum($previousValues) / count($previousValues);

        $growthRate = $avgPrevious > 0
            ? (($totalValues[0]['value'] - $avgPrevious) / $avgPrevious) * 100
            : 0;

        return [
            'total_values'            => $totalValues,
            'growth_rate'              => round($growthRate, 2),
            'avg_of_previous_values'   => round($avgPrevious, 2),
        ];
    }

    public function getStoreFeedback(GetStoreFeedbackDTO $dto): array
    {
        $response = $this->businessAnalyticsClient->getStoreFeedback($dto);
        if (!$response) {
            throw new \Exception('Failed to get store feedback');
        }

        $currentPeriodData = [];
        $previousPeriodData = [];

        foreach ($response as $item) {
            $row = [
                'start_date' => $item['start_date'] * 1000,
                'end_date' => $item['end_date'] * 1000,
                'average_rating' => $item['average_rating'] ?? 0,
                'unresolved_bad_reviews_count' => $item['unresolved_bad_reviews_count'] ?? 0,
                'resolved_reviews_count' => $item['resolved_reviews_count'] ?? 0,
                'total_bad_reviews_count' => $item['total_bad_reviews_count'] ?? 0,
                'resolution_rate' => 0,
                'resolution_rate_benchmark' => $item['resolution_rate_benchmark'] ?? 0,
            ];

            // prevent division by zero
            $row['resolution_rate'] = $row['total_bad_reviews_count'] > 0 ?
                ($row['resolved_reviews_count'] / $row['total_bad_reviews_count'])
                : 0;
            
            // Determine if this interval is current or previous based on timestamps
            if ($row['start_date'] >= $dto->startDate && $row['end_date'] <= $dto->endDate) {
                $currentPeriodData[] = $row;
            } else {
                $previousPeriodData[] = $row;
            }
        }

        // Calculate growth rate in reviews resolution rate
        $resolutionGrowthRate = $previousPeriodData[0]['total_bad_reviews_count'] > 0 ?
            (($currentPeriodData[0]['total_bad_reviews_count'] - $previousPeriodData[0]['total_bad_reviews_count']) / $previousPeriodData[0]['total_bad_reviews_count']) * 100
            : 0;
        
        return [
            'average_rating' => round($currentPeriodData[0]['average_rating'], 2),
            'unresolved_bad_reviews_count' => $currentPeriodData[0]['unresolved_bad_reviews_count'],
            'resolution_rate' => round($currentPeriodData[0]['resolution_rate'], 2),
            'resolved_reviews_count' => $currentPeriodData[0]['resolved_reviews_count'],
            'resolution_rate_benchmark' => round($currentPeriodData[0]['resolution_rate_benchmark'], 2),
            'growth_rate' => round($resolutionGrowthRate, 2),
        ];
    }
}