<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Wearepixel\Australia\FbtYear;
use Wearepixel\Australia\FinancialYear;
use Wearepixel\Australia\Gst;
use Wearepixel\Australia\State;

it('finds the state a postcode belongs to', function (string $postcode, ?State $state) {
    expect(State::fromPostcode($postcode))->toBe($state);
})->with([
    ['2000', State::NSW], ['2600', State::ACT], ['2618', State::ACT], ['2619', State::NSW], ['2900', State::ACT],
    ['2921', State::NSW], ['0200', State::ACT], ['3000', State::VIC], ['8001', State::VIC], ['4000', State::QLD],
    ['9000', State::QLD], ['5000', State::SA], ['6000', State::WA], ['7000', State::TAS], ['0800', State::NT],
    ['0000', null], ['400', null], ['40000', null], ['abcd', null],
]);

it('finds a state by code or name', function () {
    expect(State::fromName('qld'))->toBe(State::QLD)
        ->and(State::fromName(' New South Wales '))->toBe(State::NSW)
        ->and(State::fromName('Auckland'))->toBeNull()
        ->and(State::fromName(null))->toBeNull()
        ->and(State::options()['TAS'])->toBe('Tasmania')
        ->and(State::WA->timezone())->toBe('Australia/Perth');
});

it('puts 30 June and 1 July in different financial years', function () {
    $lastDay = FinancialYear::containing(CarbonImmutable::parse('2026-06-30'));
    $firstDay = FinancialYear::containing(CarbonImmutable::parse('2026-07-01'));

    expect($lastDay->label())->toBe('2025-26')
        ->and($firstDay->label())->toBe('2026-27')
        ->and($firstDay->startsOn()->toDateString())->toBe('2026-07-01')
        ->and($firstDay->endsOn()->toDateString())->toBe('2027-06-30')
        ->and($firstDay->previous()->is($lastDay))->toBeTrue()
        ->and($lastDay->next()->is($firstDay))->toBeTrue()
        ->and($firstDay->contains(CarbonImmutable::parse('2027-06-30')))->toBeTrue()
        ->and($firstDay->contains(CarbonImmutable::parse('2027-07-01')))->toBeFalse()
        ->and(FinancialYear::ending(2027)->is($firstDay))->toBeTrue();
});

it('reads the current financial year in Australian time, not UTC', function () {
    // 30 June 15:00 UTC is already 1 July in Sydney.
    $this->travelTo(CarbonImmutable::parse('2026-06-30 15:00:00', 'UTC'));

    expect(FinancialYear::current()->label())->toBe('2026-27');
});

it('numbers BAS quarters from July', function (string $date, int $quarter) {
    expect(FinancialYear::quarterOf(CarbonImmutable::parse($date)))->toBe($quarter);
})->with([['2026-07-01', 1], ['2026-09-30', 1], ['2026-10-01', 2], ['2026-12-31', 2], ['2027-01-01', 3], ['2027-03-31', 3], ['2027-04-01', 4], ['2027-06-30', 4]]);

it('runs the FBT year from April to March', function () {
    $year = FbtYear::containing(CarbonImmutable::parse('2027-03-31'));

    expect($year->label())->toBe('2026-27')
        ->and($year->startsOn()->toDateString())->toBe('2026-04-01')
        ->and($year->endsOn()->toDateString())->toBe('2027-03-31')
        ->and(FbtYear::containing(CarbonImmutable::parse('2027-04-01'))->label())->toBe('2027-28')
        ->and($year->is(FinancialYear::starting(2026)))->toBeFalse();
});

it('works GST out both ways to the cent', function () {
    expect(Gst::on(100.00))->toBe(10.00)
        ->and(Gst::add(100.00))->toBe(110.00)
        ->and(Gst::included(110.00))->toBe(10.00)
        ->and(Gst::remove(110.00))->toBe(100.00)
        ->and(Gst::included(19.99))->toBe(1.82)
        ->and(Gst::remove(19.99))->toBe(18.17)
        ->and(Gst::on(0.05))->toBe(0.01);
});

it('finds the state for a postcode stored as an integer, which has lost its leading zero', function () {
    expect(State::fromPostcode(800))->toBe(State::NT)
        ->and(State::fromPostcode(200))->toBe(State::ACT)
        ->and(State::fromPostcode('800'))->toBeNull();
});
