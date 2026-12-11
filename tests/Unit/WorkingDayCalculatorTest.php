<?php

namespace Tests\Unit;

use App\Services\WorkingDayCalculator;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class WorkingDayCalculatorTest extends TestCase
{
    public function test_it_adds_three_working_days_excluding_weekends(): void
    {
        $calculator = new WorkingDayCalculator();

        // Monday -> Thursday
        $monday = Carbon::create(2026, 12, 7, 10, 0, 0);
        $this->assertSame('2026-12-10', $calculator->addWorkingDays($monday, 3)->toDateString());

        // Wednesday -> Monday (skips Sat & Sun)
        $wednesday = Carbon::create(2026, 12, 9, 10, 0, 0);
        $this->assertSame('2026-12-14', $calculator->addWorkingDays($wednesday, 3)->toDateString());

        // Friday -> Wednesday (skips Sat & Sun)
        $friday = Carbon::create(2026, 12, 11, 10, 0, 0);
        $this->assertSame('2026-12-16', $calculator->addWorkingDays($friday, 3)->toDateString());

        // Saturday -> Wednesday (skips Sun)
        $saturday = Carbon::create(2026, 12, 12, 10, 0, 0);
        $this->assertSame('2026-12-16', $calculator->addWorkingDays($saturday, 3)->toDateString());
    }
}
