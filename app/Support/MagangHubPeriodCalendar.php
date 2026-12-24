<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final class MagangHubPeriodCalendar
{
    /** @return array{CarbonImmutable, CarbonImmutable} */
    public function dates(
        int $requestedOffset,
        ?string $internshipStartDate,
        ?string $internshipEndDate,
        ?CarbonImmutable $reference = null,
    ): array {
        $reference ??= today();
        $periodReference = $reference;
        if ($periodReference->day <= 20) {
            $periodReference = $periodReference->subMonthNoOverflow();
        }

        [$minimumOffset, $maximumOffset] = $this->offsetBounds($internshipStartDate, $internshipEndDate, $reference);
        $offset = max($minimumOffset, min($maximumOffset, $requestedOffset));
        $start = $periodReference->copy()->startOfMonth()->day(21)->addMonthsNoOverflow($offset);
        $end = $start->copy()->addMonthNoOverflow()->day(20);

        return [$start, $end];
    }

    /** @return array{int, int} */
    public function offsetBounds(
        ?string $internshipStartDate,
        ?string $internshipEndDate,
        ?CarbonImmutable $reference = null,
    ): array {
        $reference ??= today();
        if ($reference->day <= 20) {
            $reference = $reference->subMonthNoOverflow();
        }

        $activeStart = $reference->startOfMonth()->day(21);
        $firstPeriod = $internshipStartDate
            ? $this->periodAnchor(CarbonImmutable::parse($internshipStartDate))
            : $activeStart->copy()->subMonthsNoOverflow(24);
        $lastPeriod = $internshipEndDate
            ? $this->periodAnchor(CarbonImmutable::parse($internshipEndDate))
            : $activeStart;

        return [$this->monthOffset($activeStart, $firstPeriod), $this->monthOffset($activeStart, $lastPeriod)];
    }

    public function clampOffset(
        int $offset,
        ?string $internshipStartDate,
        ?string $internshipEndDate,
        ?CarbonImmutable $reference = null,
    ): int {
        [$minimumOffset, $maximumOffset] = $this->offsetBounds($internshipStartDate, $internshipEndDate, $reference);

        return max($minimumOffset, min($maximumOffset, $offset));
    }

    /** @param list<string> $offDays */
    public function isOffDay(CarbonImmutable $date, array $offDays): bool
    {
        return in_array(strtoupper($date->englishDayOfWeek), $offDays, true);
    }

    public function periodIndex(CarbonImmutable $periodStart, CarbonImmutable $internshipDate): int
    {
        $firstPeriod = $this->periodAnchor($internshipDate);
        $selectedPeriod = $this->periodAnchor($periodStart);

        return $this->monthOffset($firstPeriod, $selectedPeriod) + 1;
    }

    private function monthOffset(CarbonImmutable $reference, CarbonImmutable $target): int
    {
        return (($target->year - $reference->year) * 12) + $target->month - $reference->month;
    }

    private function periodAnchor(CarbonImmutable $date): CarbonImmutable
    {
        if ($date->day <= 20) {
            $date = $date->subMonthNoOverflow();
        }

        return $date->startOfMonth()->day(21);
    }
}
