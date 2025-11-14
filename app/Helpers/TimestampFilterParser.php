<?php

namespace App\Helpers;

use Carbon\Carbon;

class TimestampFilterParser
{
    public static function parseMultipleIntervalsForGraphs(int $startTimestamp, int $endTimestamp, $includeComparison=false): array
    {
        [$carbonStartDate, $carbonEndDate] = self::convertTimestampsToCarbonDates($startTimestamp, $endTimestamp);
        [$stepMethod, $stepAmount] = self::determineGraphStep($carbonStartDate, $carbonEndDate);
        
        $intervals = [];
        
        // Calculate intervals within each period
        $currentStart = $carbonStartDate->copy();
        while ($currentStart->timestamp < $carbonEndDate->timestamp) {
            $intervalEnd = $currentStart->copy()->{$stepMethod}($stepAmount);
            
            // Ensure we don't exceed the end date
            if ($intervalEnd->timestamp > $carbonEndDate->timestamp) {
                $intervalEnd = $carbonEndDate->copy();
            }
            
            $intervals[] = self::createPeriodArray($currentStart->timestamp, $intervalEnd->timestamp);
            
            $currentStart = $intervalEnd->copy();
        }
        
        // If comparison is requested, add equivalent intervals from the past
        if ($includeComparison) {
            [$comparisonStartTimestamp, $comparisonEndTimestamp] = self::detectNextComparisonDates($startTimestamp, $endTimestamp);
            $comparisonIntervals = self::parseMultipleIntervalsForGraphs($comparisonStartTimestamp, $comparisonEndTimestamp, false);
            $intervals = array_merge($intervals, $comparisonIntervals);
        }
        
        return $intervals;
    }

    /**
     * Determine the previous comparison period for graphs.
     * Backward by the exact number of days in the original range.
     */
    public static function detectNextComparisonDates(int $startTimestamp, int $endTimestamp): array
    {
        [$startDate, $endDate] = self::convertTimestampsToCarbonDates($startTimestamp, $endTimestamp);
        $durationInDays = self::calculateDurationInDays($startDate, $endDate);

        // Calculate comparison period dates
        $comparisonStartDate = $startDate->copy()->subDays($durationInDays);
        $comparisonEndDate = $endDate->copy()->subDays($durationInDays);
        return [$comparisonStartDate->getTimestamp() * 1000, $comparisonEndDate->getTimestamp() * 1000];
    }

    /**
     * Parse intervals for single comparison (current + direct previous period only)
     * Used for feedback metrics that only need to compare with the immediate previous period
     * Generates current week and previous week periods regardless of input dates
     */
    public static function parseIntervalsForSingleComparison(int $startTimestamp, int $endTimestamp): array
    {
        $periods = [];
        
        // Get current week (Saturday to Friday of current week) 
        // the same behavior as the frontend for getting the current week
        $now = now();
        $currentWeekStart = $now->copy()->startOfWeek(Carbon::SUNDAY);
        $currentWeekEnd = $now->copy()->endOfWeek(Carbon::SATURDAY);
        
        // Current week period
        $periods[] = self::createPeriodArray($currentWeekStart->timestamp, $currentWeekEnd->timestamp);

        // Previous week period (Saturday to Friday of previous week)
        $previousWeekStart = $currentWeekStart->copy()->subWeek();
        $previousWeekEnd = $currentWeekEnd->copy()->subWeek();
        $periods[] = self::createPeriodArray($previousWeekStart->timestamp, $previousWeekEnd->timestamp);

        return $periods;
    }

    public static function parseIntervalsForCards(int $startTimestamp, int $endTimestamp): array
    {
        [$startDate, $endDate] = self::convertTimestampsToCarbonDates($startTimestamp, $endTimestamp);
        
        $periods = [];
        
        // Current period
        $periods[] = self::createPeriodArray($startDate->timestamp, $endDate->timestamp);

        // Determine card comparison windows based on duration
        $durationDays = self::calculateDurationInDays($startDate, $endDate);

        // For long custom periods (> 1 year), do not add auto comparisons
        if ($durationDays > 365) {
            return $periods;
        }

        // Short to medium ranges: compare with previous same-sized windows
        // Strategy: for up to a year, include last 3 comparable windows.
        $shiftMethod = self::determineCardShiftMethod($durationDays);

        for ($i = 0; $i < 3; $i++) {
            $previousStart = $startDate->copy()->{$shiftMethod}($i + 1);
            $previousEnd = $endDate->copy()->{$shiftMethod}($i + 1);
            $periods[] = self::createPeriodArray($previousStart->timestamp, $previousEnd->timestamp);
        }

        return $periods;
    }

    /**
     * Choose the shifting method for card comparisons based on duration.
     *
     * Cards compare the current window to prior windows of the same shape
     * by shifting start/end boundaries using calendar-aware steps:
     * - < 7 days: shift by weeks (subWeeks)
     * - < 30 days: shift by months (subMonths)
     * - ≤ 365 days: shift by years (subYears)
     */
    private static function determineCardShiftMethod(float $durationDays): string
    {
        if ($durationDays < 7) {
            return 'subWeeks';
        }
        if ($durationDays < 30) {
            return 'subMonths';
        }
        if ($durationDays <= 365) {
            return 'subYears';
        }
        return 'subYears';
    }

    /**
     * Determine the stepping configuration for graph intervals based on duration
     * Rules:
     * - 1–3 days → 6 hours
     * - < 1 week → daily
     * - 1–4 weeks or 1 month → weekly
     * - 1–4 months → biweekly (2 weeks)
     * - > 4 months and < 1 year → monthly
     * - ≥ 1 year → quarterly (3 months)
     */
    private static function determineGraphStep(Carbon $startDate, Carbon $endDate): array
    {
        $durationDays = self::calculateDurationInDays($startDate, $endDate);

        if ($durationDays <= 3) {
            return ['addHours', 6];
        }

        if ($durationDays <= 7) {
            return ['addDays', 1];
        }

        if ($durationDays <= 31) {
            return ['addWeeks', 1];
        }

        if ($durationDays <= 124) { // up to ~4 months
            return ['addWeeks', 2];
        }

        if ($durationDays <= 365) {
            return ['addMonths', 1];
        }

        return ['addMonths', 3];
    }


    private static function convertTimestampsToCarbonDates(int $startTimestamp, int $endTimestamp): array
    {
        $startDate = Carbon::createFromTimestampMs($startTimestamp);
        $endDate = Carbon::createFromTimestampMs($endTimestamp);
        
        return [$startDate, $endDate];
    }
    
    private static function calculateDurationInDays(Carbon $startDate, Carbon $endDate, bool $absolute = true): float
    {
        $seconds = $endDate->diffInSeconds($startDate, $absolute);
        return ceil($seconds / 86400); // 86400 seconds = 1 day
    }
    
    private static function createPeriodArray(int $startTimestamp, int $endTimestamp): array
    {
        $startTimestampMS = $startTimestamp * 1000;
        $endTimestampMS = $endTimestamp * 1000;
        [$startDate, $endDate] = self::convertTimestampsToCarbonDates($startTimestampMS, $endTimestampMS);
        return [
            'label' => $startDate->format('d F Y') . ' - ' . $endDate->format('d F Y'),
            'start_date' => $startTimestamp,
            'end_date' => $endTimestamp,
        ];
    }

}