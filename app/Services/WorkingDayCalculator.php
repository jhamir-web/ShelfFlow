<?php

namespace App\Services;

use Carbon\CarbonInterface;

class WorkingDayCalculator
{
    /**
     * Add a number of working days (Monday–Friday) to a date,
     * excluding the start/issuance date and skipping Saturdays and Sundays.
     */
    public function addWorkingDays(CarbonInterface $startDate, int $workingDays = 3): CarbonInterface
    {
        $date = $startDate->copy();
        $added = 0;

        while ($added < $workingDays) {
            $date = $date->addDay();

            if (! $date->isWeekend()) {
                $added++;
            }
        }

        return $date;
    }

    /**
     * Count overdue working days (Monday–Friday) strictly after the due date
     * up to and including the return confirmation date.
     */
    public function countOverdueWorkingDays(CarbonInterface $dueDate, CarbonInterface $returnDate): int
    {
        $dueDay = $dueDate->copy()->startOfDay();
        $returnDay = $returnDate->copy()->startOfDay();

        if ($returnDay->lessThanOrEqualTo($dueDay)) {
            return 0;
        }

        $overdueDays = 0;
        $cursor = $dueDay->copy()->addDay();

        while ($cursor->lessThanOrEqualTo($returnDay)) {
            if (! $cursor->isWeekend()) {
                $overdueDays++;
            }
            $cursor = $cursor->addDay();
        }

        return $overdueDays;
    }
}
