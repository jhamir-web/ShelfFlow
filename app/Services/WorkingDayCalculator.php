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
}
