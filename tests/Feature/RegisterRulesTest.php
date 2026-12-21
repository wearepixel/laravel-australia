<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Wearepixel\Australia\Abr\AbrException;
use Wearepixel\Australia\Rules\Abn;

beforeEach(fn () => Http::preventStrayRequests());

function validateAbn(array|string $rules, array $data = [], array $register = []): Illuminate\Validation\Validator
{
    Http::fake(['abr.business.gov.au/*' => Http::response(abrResponse([
        'EntityName' => 'ACME TRADING PTY LTD',
        'BusinessName' => ['Acme Hardware'],
        ...$register,
    ]))]);

    return Validator::make(['abn' => '51 824 753 556', ...$data], ['abn' => $rules]);
}

it('passes an active ABN whose name matches another field', function (array|string $rules) {
    expect(validateAbn($rules, ['company_name' => 'Acme Trading'])->passes())->toBeTrue();
})->with([
    'rule object' => [[(new Abn)->active()->matches('company_name')]],
    'rule string' => ['abn|abn_active|abn_matches:company_name'],
]);

it('does not call the register for a plain abn rule', function (array|string $rules) {
    Http::fake();

    expect(Validator::make(['abn' => '51 824 753 556'], ['abn' => $rules])->passes())->toBeTrue();

    Http::assertNothingSent();
})->with([[[new Abn]], ['abn']]);

it('does not call the register for an ABN with a wrong check digit', function (array|string $rules) {
    Http::fake();

    $validator = Validator::make(['abn' => '51 824 753 557'], ['abn' => $rules]);

    expect($validator->errors()->first('abn'))->toBe('The abn field must be a valid ABN.');

    Http::assertNothingSent();
})->with([[[(new Abn)->active()]], ['abn_active']]);

it('fails a cancelled ABN', function (array|string $rules) {
    $validator = validateAbn($rules, register: ['AbnStatus' => 'Cancelled']);

    expect($validator->errors()->first('abn'))->toBe('The abn field must be an active ABN.');
})->with([[[(new Abn)->active()]], ['abn_active']]);

it('fails an ABN the register does not hold', function (array|string $rules) {
    $validator = validateAbn($rules, register: ['EntityName' => '', 'Message' => 'Search text is not a valid ABN or ACN']);

    expect($validator->errors()->first('abn'))->toBe('The abn field must be an ABN on the Australian Business Register.');
})->with([[[(new Abn)->active()]], ['abn_active'], ['abn_matches:company_name']]);

it('fails an ABN registered to a different name', function (array|string $rules) {
    $validator = validateAbn($rules, ['company_name' => 'Globex']);

    expect($validator->errors()->first('abn'))->toBe('The abn field must be the ABN of the business named in company name.');
})->with([[[(new Abn)->matches('company_name')]], ['abn_matches:company_name']]);

it('accepts a cancelled ABN when only the name is being matched', function () {
    expect(validateAbn('abn_matches:company_name', ['company_name' => 'Acme Hardware'], ['AbnStatus' => 'Cancelled'])->passes())->toBeTrue();
});

it('fails when the name field holds nothing to match against', function (array $data) {
    $validator = validateAbn('abn_matches:company_name', $data);

    expect($validator->errors()->first('abn'))->toBe('The abn field must be the ABN of the business named in company name.');
})->with([
    'missing' => [[]],
    'empty' => [['company_name' => ' ']],
    'an array' => [['company_name' => ['Acme Trading']]],
    'a number' => [['company_name' => 123]],
]);

it('refuses an abn_matches rule that names no field', function (Closure $rules) {
    validateAbn($rules())->passes();
})->with([
    'rule string' => [fn () => 'abn_matches'],
    'rule object' => [fn () => [(new Abn)->matches('')]],
])->throws(InvalidArgumentException::class);

it('matches each row of an array against the name in the same row', function (Closure $rules) {
    Http::fake(['abr.business.gov.au/*' => Http::response(abrResponse(['EntityName' => 'ACME TRADING PTY LTD']))]);

    $validator = Validator::make(['suppliers' => [
        ['abn' => '51 824 753 556', 'name' => 'Acme Trading'],
        ['abn' => '51 824 753 556', 'name' => 'Globex'],
    ]], ['suppliers.*.abn' => $rules()]);

    expect($validator->errors()->keys())->toBe(['suppliers.1.abn']);
})->with([
    'rule string' => [fn () => 'abn_matches:suppliers.*.name'],
    'rule object' => [fn () => [(new Abn)->matches('suppliers.*.name')]],
]);

it('keeps a message the app has set for the rule', function () {
    Http::fake(['abr.business.gov.au/*' => Http::response(abrResponse(['AbnStatus' => 'Cancelled']))]);

    $validator = Validator::make(['abn' => '51 824 753 556'], ['abn' => 'abn_active'], ['abn.abn_active' => 'That ABN is not trading.']);

    expect($validator->errors()->first('abn'))->toBe('That ABN is not trading.');
});

it('does not treat a response that is not an outage as one, even when outages are let through', function (int $status) {
    config(['australia.abr.when_unavailable' => 'pass']);
    Http::fake(['abr.business.gov.au/*' => Http::response('Forbidden', $status)]);

    Validator::make(['abn' => '51 824 753 556'], ['abn' => 'abn_active'])->passes();
})->with([401, 403, 404])->throws(AbrException::class);

it('does not treat a page that is not the register\'s answer as an outage', function () {
    config(['australia.abr.when_unavailable' => 'pass']);
    Http::fake(['abr.business.gov.au/*' => Http::response('<html>Blocked</html>')]);

    Validator::make(['abn' => '51 824 753 556'], ['abn' => 'abn_active'])->passes();
})->throws(AbrException::class);

it('asks the register once for an ABN it does not hold, across both rules', function () {
    $validator = validateAbn('abn_active|abn_matches:company_name', ['company_name' => 'Acme'], ['EntityName' => '', 'Message' => 'No record found']);

    expect($validator->fails())->toBeTrue();

    Http::assertSentCount(1);
});

it('fails when the register is down, and reports it', function (array|string $rules) {
    Exceptions::fake();
    Http::fake(['abr.business.gov.au/*' => fn () => throw new ConnectionException('timed out')]);

    $validator = Validator::make(['abn' => '51 824 753 556'], ['abn' => $rules]);

    expect($validator->errors()->first('abn'))->toBe('The abn field could not be checked against the Australian Business Register. Please try again.');

    Exceptions::assertReported(AbrException::class);
})->with([[[(new Abn)->active()]], ['abn_active']]);

it('passes when the register is down and the app is set to let that through', function (array|string $rules) {
    Exceptions::fake();
    config(['australia.abr.when_unavailable' => 'pass']);
    Http::fake(['abr.business.gov.au/*' => Http::response(status: 503)]);

    expect(Validator::make(['abn' => '51 824 753 556'], ['abn' => $rules])->passes())->toBeTrue();

    Exceptions::assertReported(AbrException::class);
})->with([[[(new Abn)->active()]], ['abn_active']]);

it('throws rather than failing validation when no GUID is configured', function () {
    config(['australia.abr.guid' => null]);
    Http::fake();

    Validator::make(['abn' => '51 824 753 556'], ['abn' => 'abn_active'])->passes();
})->throws(AbrException::class);

it('uses a custom attribute name for the other field', function () {
    $validator = validateAbn('abn_matches:company_name', ['company_name' => 'Globex']);
    $validator->setAttributeNames(['abn' => 'ABN', 'company_name' => 'business name']);

    expect($validator->errors()->first('abn'))->toBe('The ABN field must be the ABN of the business named in business name.');
});
