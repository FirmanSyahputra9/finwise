<?php

use App\Support\MagangHubPeriodCalendar;
use Carbon\CarbonImmutable;

it('uses the 21st through 20th calendar and clamps to internship bounds', function () {
    $calendar = new MagangHubPeriodCalendar;
    $reference = CarbonImmutable::parse('2026-12-18');

    expect($calendar->offsetBounds('2026-09-21', '2027-03-20', $reference))->toBe([-2, 3])
        ->and($calendar->clampOffset(-9, '2026-09-21', '2027-03-20', $reference))->toBe(-2)
        ->and($calendar->dates(0, '2026-09-21', '2027-03-20', $reference))
        ->toEqual([
            CarbonImmutable::parse('2026-11-21'),
            CarbonImmutable::parse('2026-12-20'),
        ]);
});

it('moves the active period forward on the 21st and calculates its index', function () {
    $calendar = new MagangHubPeriodCalendar;
    $reference = CarbonImmutable::parse('2026-12-21');
    [$start, $end] = $calendar->dates(0, '2026-09-21', '2027-03-20', $reference);

    expect($start->toDateString())->toBe('2026-12-21')
        ->and($end->toDateString())->toBe('2027-01-20')
        ->and($calendar->periodIndex($start, CarbonImmutable::parse('2026-09-21')))->toBe(4);
});

it('matches off days against the English day name in the supplied profile', function () {
    $calendar = new MagangHubPeriodCalendar;

    expect($calendar->isOffDay(CarbonImmutable::parse('2026-12-26'), ['SATURDAY', 'SUNDAY']))->toBeTrue()
        ->and($calendar->isOffDay(CarbonImmutable::parse('2026-12-25'), ['SATURDAY', 'SUNDAY']))->toBeFalse();
});
