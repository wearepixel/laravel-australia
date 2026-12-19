<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Wearepixel\Australia\Rules\Abn;
use Wearepixel\Australia\Rules\Acn;
use Wearepixel\Australia\Rules\Bsb;
use Wearepixel\Australia\Rules\Medicare;
use Wearepixel\Australia\Rules\Mobile;
use Wearepixel\Australia\Rules\Postcode;
use Wearepixel\Australia\Rules\Tfn;
use Wearepixel\Australia\State;

it('passes valid values through every rule object', function () {
    $validator = Validator::make([
        'abn' => '51 824 753 556',
        'acn' => '004 085 616',
        'tfn' => '123 456 782',
        'bsb' => '062-000',
        'medicare' => '2123 45670 1',
        'mobile' => '0412 345 678',
        'postcode' => '4000',
    ], [
        'abn' => [new Abn],
        'acn' => [new Acn],
        'tfn' => [new Tfn],
        'bsb' => [new Bsb],
        'medicare' => [new Medicare],
        'mobile' => [new Mobile],
        'postcode' => [(new Postcode)->in(State::QLD)],
    ]);

    expect($validator->passes())->toBeTrue();
});

it('fails invalid values with a readable message', function () {
    $validator = Validator::make([
        'abn' => '51 824 753 557',
        'acn' => '004 085 617',
        'tfn' => '123 456 783',
        'bsb' => '0620',
        'medicare' => '2123 45671 1',
        'mobile' => '07 3000 0000',
        'postcode' => '0000',
    ], [
        'abn' => [new Abn],
        'acn' => [new Acn],
        'tfn' => [new Tfn],
        'bsb' => [new Bsb],
        'medicare' => [new Medicare],
        'mobile' => [new Mobile],
        'postcode' => [new Postcode],
    ]);

    expect($validator->errors()->keys())->toBe(['abn', 'acn', 'tfn', 'bsb', 'medicare', 'mobile', 'postcode'])
        ->and($validator->errors()->first('abn'))->toBe('The abn field must be a valid ABN.')
        ->and($validator->errors()->first('mobile'))->toBe('The mobile field must be an Australian mobile number.');
});

it('fails a postcode from another state', function () {
    $validator = Validator::make(['postcode' => '2000'], ['postcode' => [(new Postcode)->in('Queensland')]]);

    expect($validator->errors()->first('postcode'))->toBe('The postcode field must be a postcode in Queensland.');
});

it('offers the rules by name in a rule string', function () {
    $rules = [
        'abn' => 'required|abn',
        'acn' => 'acn',
        'tfn' => 'tfn',
        'bsb' => 'bsb',
        'medicare' => 'medicare',
        'mobile' => 'au_mobile',
        'postcode' => 'au_postcode',
    ];

    $valid = Validator::make([
        'abn' => '51824753556', 'acn' => '004085616', 'tfn' => '123456782', 'bsb' => '062000',
        'medicare' => '2123456701', 'mobile' => '0412345678', 'postcode' => '4000',
    ], $rules);

    $invalid = Validator::make([
        'abn' => '51824753557', 'acn' => '004085617', 'tfn' => '123456783', 'bsb' => '0620',
        'medicare' => '2123456711', 'mobile' => '0730000000', 'postcode' => '0000',
    ], $rules);

    expect($valid->passes())->toBeTrue()
        ->and($invalid->errors()->keys())->toBe(array_keys($rules))
        ->and($invalid->errors()->first('postcode'))->toBe('The postcode field must be an Australian postcode.');
});
