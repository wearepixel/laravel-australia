<?php

declare(strict_types=1);

use Wearepixel\Australia\Abn;
use Wearepixel\Australia\Acn;
use Wearepixel\Australia\Bsb;
use Wearepixel\Australia\Medicare;
use Wearepixel\Australia\Mobile;
use Wearepixel\Australia\Tfn;

it('accepts real ABNs however they are written', function (mixed $abn) {
    expect(Abn::isValid($abn))->toBeTrue();
})->with(['51824753556', '51 824 753 556', '53 004 085 616', 51824753556]);

it('rejects numbers that fail the ABN check', function (mixed $abn) {
    expect(Abn::isValid($abn))->toBeFalse();
})->with(['51824753557', '5182475355', '518247535566', '00000000000', '51 824 753 55a', '', null, 3.14]);

it('formats an ABN', function () {
    expect(Abn::format('51824753556'))->toBe('51 824 753 556')
        ->and(Abn::format('nope'))->toBeNull();
});

it('checks ACNs against the ASIC check digit', function () {
    expect(Acn::isValid('004 085 616'))->toBeTrue()
        ->and(Acn::isValid('000 000 019'))->toBeTrue()
        ->and(Acn::isValid('010 499 966'))->toBeTrue()
        ->and(Acn::isValid('004 085 617'))->toBeFalse()
        ->and(Acn::isValid('00408561'))->toBeFalse()
        ->and(Acn::format('004085616'))->toBe('004 085 616');
});

it('checks nine and eight digit TFNs', function () {
    expect(Tfn::isValid('123 456 782'))->toBeTrue()
        ->and(Tfn::isValid('123 456 783'))->toBeFalse()
        ->and(Tfn::isValid('000 000 000'))->toBeFalse()
        ->and(Tfn::isValid('1234567'))->toBeFalse()
        ->and(Tfn::format('123456782'))->toBe('123 456 782');
});

it('checks the shape of a BSB', function () {
    expect(Bsb::isValid('062-000'))->toBeTrue()
        ->and(Bsb::isValid('062000'))->toBeTrue()
        ->and(Bsb::isValid('06200'))->toBeFalse()
        ->and(Bsb::isValid('000-000'))->toBeFalse()
        ->and(Bsb::format('062000'))->toBe('062-000');
});

it('checks Medicare card numbers with or without the reference number', function () {
    expect(Medicare::isValid('2123 45670 1'))->toBeTrue()
        ->and(Medicare::isValid('2123 45670 1 2'))->toBeTrue()
        ->and(Medicare::isValid('2123 45671 1'))->toBeFalse()
        ->and(Medicare::isValid('1123 45670 1'))->toBeFalse()
        ->and(Medicare::isValid('212345670'))->toBeFalse()
        ->and(Medicare::format('21234567012'))->toBe('2123 45670 1 2');
});

it('normalises Australian mobile numbers to E.164', function (string $input) {
    expect(Mobile::normalise($input))->toBe('+61412345678');
})->with(['0412 345 678', '0412345678', '+61 412 345 678', '61412345678', '(0412) 345-678']);

it('rejects numbers that are not Australian mobiles', function (mixed $input) {
    expect(Mobile::normalise($input))->toBeNull();
})->with(['07 3000 0000', '0512345678', '041234567', '+64 21 123 4567', '', null]);

it('formats a mobile the way it is written locally', function () {
    expect(Mobile::format('+61412345678'))->toBe('0412 345 678');
});

it('accepts an eight-digit TFN under either published check', function (string $tfn, bool $valid) {
    expect(Tfn::isValid($tfn))->toBe($valid);
})->with([
    'first eight of the nine-digit weights' => ['12345679', true],
    'separate eight-digit weights' => ['12345677', true],
    'neither' => ['12345678', false],
]);
