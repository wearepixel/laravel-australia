<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Wearepixel\Australia\Abr\AbnDetails;
use Wearepixel\Australia\Abr\AbrException;
use Wearepixel\Australia\Facades\Abr;
use Wearepixel\Australia\State;

function abrResponse(array $overrides = []): string
{
    return 'callback('.json_encode([
        'Abn' => '51824753556',
        'AbnStatus' => 'Active',
        'AbnStatusEffectiveFrom' => '1999-11-01',
        'Acn' => '',
        'AddressDate' => '2014-09-01',
        'AddressPostcode' => '2601',
        'AddressState' => 'ACT',
        'BusinessName' => ['Tax Office'],
        'EntityName' => 'AUSTRALIAN TAXATION OFFICE',
        'EntityTypeCode' => 'CGE',
        'EntityTypeName' => 'Commonwealth Government Entity',
        'Gst' => '2000-07-01',
        'Message' => '',
        ...$overrides,
    ]).')';
}

beforeEach(fn () => Http::preventStrayRequests());

it('looks an ABN up on the register', function () {
    Http::fake(['abr.business.gov.au/*' => Http::response(abrResponse())]);

    $details = Abr::lookup('51 824 753 556');

    expect($details->entityName)->toBe('AUSTRALIAN TAXATION OFFICE')
        ->and($details->entityType)->toBe('Commonwealth Government Entity')
        ->and($details->acn)->toBeNull()
        ->and($details->isActive())->toBeTrue()
        ->and($details->isRegisteredForGst())->toBeTrue()
        ->and($details->state())->toBe(State::ACT)
        ->and($details->nameMatches('  australian   taxation office '))->toBeTrue()
        ->and($details->nameMatches('tax office'))->toBeTrue()
        ->and($details->nameMatches('Tax Department'))->toBeFalse()
        ->and($details->addressMatches('ACT', '2601'))->toBeTrue()
        ->and($details->addressMatches(State::NSW, '2601'))->toBeFalse();

    Http::assertSent(fn (Request $request) => $request['abn'] === '51824753556' && $request['guid'] === 'test-guid');
});

it('asks the register once per ABN', function () {
    Http::fake(['abr.business.gov.au/*' => Http::response(abrResponse())]);

    Abr::lookup('51824753556');
    $second = Abr::lookup('51 824 753 556');

    expect($second->entityName)->toBe('AUSTRALIAN TAXATION OFFICE');

    Http::assertSentCount(1);
});

it('does not ask the register about a number that is not an ABN', function () {
    Http::fake();

    expect(Abr::lookup('51 824 753 557'))->toBeNull();

    Http::assertNothingSent();
});

it('returns null for an ABN the register does not hold', function () {
    Http::fake(['abr.business.gov.au/*' => Http::response(abrResponse([
        'EntityName' => '', 'AbnStatus' => '', 'Message' => 'Search text is not a valid ABN or ACN',
    ]))]);

    expect(Abr::lookup('51824753556'))->toBeNull();
});

it('reports a cancelled ABN as inactive and not registered for GST', function () {
    Http::fake(['abr.business.gov.au/*' => Http::response(abrResponse(['AbnStatus' => 'Cancelled', 'Gst' => null]))]);

    $details = Abr::lookup('51824753556');

    expect($details->isActive())->toBeFalse()
        ->and($details->isRegisteredForGst())->toBeFalse();
});

it('throws when the register rejects the GUID', function () {
    Http::fake(['abr.business.gov.au/*' => Http::response(abrResponse([
        'EntityName' => '', 'Message' => 'The GUID entered is not recognised as a Registered Party',
    ]))]);

    Abr::lookup('51824753556');
})->throws(AbrException::class, 'rejected the configured GUID');

it('throws when no GUID is configured', function () {
    config(['australia.abr.guid' => null]);
    Http::fake();

    expect(fn () => Abr::lookup('51824753556'))->toThrow(AbrException::class, 'No ABR GUID');

    Http::assertNothingSent();
});

it('throws when the register is down, and does not cache the failure', function () {
    Http::fake(['abr.business.gov.au/*' => Http::sequence()
        ->push('Service Unavailable', 503)
        ->push(abrResponse())]);

    expect(fn () => Abr::lookup('51824753556'))->toThrow(AbrException::class, 'HTTP 503');
    expect(Abr::lookup('51824753556')->entityName)->toBe('AUSTRALIAN TAXATION OFFICE');
});

it('throws when the connection fails', function () {
    Http::fake(fn () => throw new ConnectionException('timed out'));

    Abr::lookup('51824753556');
})->throws(AbrException::class, 'could not be reached');

it('matches a name however the company suffix and punctuation are written', function (string $given, bool $matches) {
    $details = new AbnDetails(
        abn: '33102417032',
        entityName: 'SMITH & JONES HOLDINGS PTY LTD',
        status: 'Active',
        businessNames: ["Smith's Hardware"],
    );

    expect($details->nameMatches($given))->toBe($matches);
})->with([
    ['Smith & Jones Holdings Pty Ltd', true],
    ['Smith and Jones Holdings', true],
    ['SMITH & JONES HOLDINGS PTY. LIMITED', true],
    ['Smith and Jones Holdings Proprietary Limited', true],
    ['Smiths Hardware', true],
    ['Smith & Jones', false],
    ['Jones Holdings Pty Ltd', false],
    ['Pty Ltd', false],
    ['', false],
]);

it('matches a sole trader, whom the register writes surname first', function (string $given, bool $matches) {
    $details = new AbnDetails(abn: '51824753556', entityName: "O'BRIEN-SMITH, JANE MARY", status: 'Active', entityType: 'Individual/Sole Trader');

    expect($details->nameMatches($given))->toBe($matches);
})->with([
    ['Jane Mary O\'Brien-Smith', true],
    ['Jane O\'Brien-Smith', true],
    ['jane obrien smith', true],
    ['O\'Brien-Smith, Jane Mary', true],
    ['OBrien-Smith Jane', true],
    ['Mary O\'Brien-Smith', false],
    ['Jane Smith', false],
    ['Jane', false],
]);

it('does not read a company with a comma in its name as a person', function () {
    $details = new AbnDetails(abn: '51824753556', entityName: 'SMITH, JONES AND ASSOCIATES PTY LTD', status: 'Active', entityType: 'Australian Private Company');

    expect($details->nameMatches('Jones Smith'))->toBeFalse()
        ->and($details->nameMatches('Smith Jones & Associates'))->toBeTrue();
});
