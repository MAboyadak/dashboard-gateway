<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\DTOs\BusinessAnalytics\GetBusinessAnalyticsDTO;
use App\DTOs\BusinessAnalytics\GetSinglePeriodMetricDTO;
use App\DTOs\BusinessAnalytics\GetStoreFeedbackDTO;
use App\Services\BusinessAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Helpers\TimestampFilterParser;

class BusinessAnalyticsController extends Controller
{
    public function __construct(
        private BusinessAnalyticsService $businessAnalyticsService
    ) {
    }

    /**
     * Get net sales for a specific store and branches
     */
    public function getNetSales(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetBusinessAnalyticsDTO::getValidationRules());
            $comparisonPeriods = TimestampFilterParser::parseIntervalsForCards(
                $validated['start_date'],
                $validated['end_date']
            );

            $dto = new GetBusinessAnalyticsDTO(
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? [],
                searchPeriods: $comparisonPeriods,
                startDate: $validated['start_date'],
                endDate: $validated['end_date']
            );            

            $netSales = $this->businessAnalyticsService->getNetSales($dto);

            return response()->json($netSales, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'],
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }

    /**
     * Get total orders for a specific store and branches
     */
    public function getTotalOrders(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetBusinessAnalyticsDTO::getValidationRules());
            $comparisonPeriods = TimestampFilterParser::parseIntervalsForCards(
                $validated['start_date'],
                $validated['end_date']
            );

            $dto = new GetBusinessAnalyticsDTO(
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? [],
                searchPeriods: $comparisonPeriods,
                startDate: $validated['start_date'],
                endDate: $validated['end_date']
            );

            $totalOrders = $this->businessAnalyticsService->getTotalOrders($dto);

            return response()->json($totalOrders, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'],
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }

    /**
     * Get total customers for a specific store and branches
     */
    public function getTotalCustomers(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetBusinessAnalyticsDTO::getValidationRules());
            $comparisonPeriods = TimestampFilterParser::parseIntervalsForCards(
                $validated['start_date'],
                $validated['end_date']
            );

            $dto = new GetBusinessAnalyticsDTO(
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? [],
                searchPeriods: $comparisonPeriods,
                startDate: $validated['start_date'],
                endDate: $validated['end_date']
            );

            $totalCustomers = $this->businessAnalyticsService->getTotalCustomers($dto);

            return response()->json($totalCustomers, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'],
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }
    
    /**
     * Get average ticket size for a specific store and branches
     */
    public function getAvgTicketSize(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetBusinessAnalyticsDTO::getValidationRules());
            $comparisonPeriods = TimestampFilterParser::parseIntervalsForCards(
                $validated['start_date'],
                $validated['end_date']
            );

            $dto = new GetBusinessAnalyticsDTO(
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? [],
                searchPeriods: $comparisonPeriods,
                startDate: $validated['start_date'],
                endDate: $validated['end_date']
            );

            $avgTicketSize = $this->businessAnalyticsService->getAvgTicketSize($dto);

            return response()->json($avgTicketSize, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'],
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }

    public function getSalesGraph(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetBusinessAnalyticsDTO::getValidationRules());

            // Generate time intervals for the graph
            $timeIntervals = TimestampFilterParser::parseMultipleIntervalsForGraphs(
                $validated['start_date'],
                $validated['end_date'],
                true
            );
            // $comparisonPeriods = [...$timeIntervals['current'], ...$timeIntervals['comparison']];
            $dto = new GetBusinessAnalyticsDTO(
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? [],
                searchPeriods: $timeIntervals,
                startDate: $validated['start_date'],
                endDate: $validated['end_date']
            );

            $salesGraph = $this->businessAnalyticsService->getSalesGraph($dto);

            return response()->json($salesGraph, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'],
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }

    public function getOrdersGraph(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetBusinessAnalyticsDTO::getValidationRules());

            $timeIntervals = TimestampFilterParser::parseMultipleIntervalsForGraphs(
                $validated['start_date'],
                $validated['end_date'],
                true
            );

            $dto = new GetBusinessAnalyticsDTO(
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? [],
                searchPeriods: $timeIntervals,
                startDate: $validated['start_date'],
                endDate: $validated['end_date']
            );

            $ordersGraph = $this->businessAnalyticsService->getOrdersGraph($dto);

            return response()->json($ordersGraph, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'],
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }

    public function getTopBranches(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetSinglePeriodMetricDTO::getValidationRules());

            $dto = new GetSinglePeriodMetricDTO(
                storeId: $request->user_data['store_id'],
                searchPeriod: [
                    'start_date' => $validated['start_date'] / 1000,
                    'end_date' => $validated['end_date'] / 1000
                ],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? []
            );

            $branches = $this->businessAnalyticsService->getTopBranches($dto);
            $branches = array_slice($branches, 0, $dto->limit);

            return response()->json($branches, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'] ?? null,
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }

    public function getMostSellingItems(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetSinglePeriodMetricDTO::getValidationRules());

            $dto = new GetSinglePeriodMetricDTO(
                storeId: $request->user_data['store_id'],
                searchPeriod: [
                    'start_date' => $validated['start_date'] / 1000,
                    'end_date' => $validated['end_date'] / 1000
                ],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? []
            );

            $items = $this->businessAnalyticsService->getMostSellingItems($dto);
            $items = array_slice($items, 0, $dto->limit);

            return response()->json($items, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'] ?? null,
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }

    /**
     * Get store feedback metrics for a specific store and branches
     */
    public function getStoreFeedback(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(GetStoreFeedbackDTO::getValidationRules());
            $comparisonPeriods = TimestampFilterParser::parseIntervalsForSingleComparison(
                $validated['start_date'],
                $validated['end_date']
            );

            // we use custom dates for the comparison periods whatever the input dates are
            // because the comparison periods are always the current week and the previous week
            // so we use the custom dates for the comparison periods
            // and (* 1000) as the response from prev step is in seconds (as analytics svc expects)
            $dto = new GetStoreFeedbackDTO(
                storeId: $request->user_data['store_id'],
                branchIds: $validated['branch_ids'] ?? $request->user_data['branch_ids'] ?? [],
                searchPeriods: $comparisonPeriods,
                startDate: $comparisonPeriods[0]['start_date'] * 1000,
                endDate: $comparisonPeriods[0]['end_date'] * 1000
            );

            $feedback = $this->businessAnalyticsService->getStoreFeedback($dto);

            return response()->json($feedback, 200);

        } catch (\Exception $e) {
            return $this->handleGeneralException($e, [
                'store_id' => $request->user_data['store_id'],
                'branch_ids' => $request->input('branch_ids'),
                'start_date' => $request->input('start_date'),
                'end_date' => $request->input('end_date'),
            ]);
        }
    }
}