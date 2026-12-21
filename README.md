[![Laravel Australia](.github/banner.png)](https://wearepixel.com.au/docs/laravel-australia)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/wearepixel/laravel-australia.svg)](https://packagist.org/packages/wearepixel/laravel-australia)
[![Tests](https://img.shields.io/github/actions/workflow/status/wearepixel/laravel-australia/tests.yml?label=tests)](https://github.com/wearepixel/laravel-australia/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/packagist/php-v/wearepixel/laravel-australia.svg)](https://packagist.org/packages/wearepixel/laravel-australia)
[![Total Downloads](https://img.shields.io/packagist/dt/wearepixel/laravel-australia.svg)](https://packagist.org/packages/wearepixel/laravel-australia)
[![License](https://img.shields.io/packagist/l/wearepixel/laravel-australia.svg)](https://packagist.org/packages/wearepixel/laravel-australia)

The Australian plumbing every local Laravel app ends up writing: validation rules for ABNs, ACNs, TFNs, BSBs, Medicare cards, mobiles and postcodes, Australian Business Register lookups, GST, states and financial years. Full documentation is at [wearepixel.com.au/docs/laravel-australia](https://wearepixel.com.au/docs/laravel-australia).

## Requirements

- PHP 8.4+
- Laravel 11, 12 or 13

## Installation

```bash
composer require wearepixel/laravel-australia
```

## Validation

Use the rule objects, or the rule names in a rule string.

```php
use Wearepixel\Australia\Rules\Abn;
use Wearepixel\Australia\Rules\Postcode;
use Wearepixel\Australia\State;

$request->validate([
    'abn' => ['required', new Abn],
    'postcode' => ['required', (new Postcode)->in(State::QLD)],
    'mobile' => 'required|au_mobile',
]);
```

| Rule object | Rule name     | Checks                                                               |
| ----------- | ------------- | -------------------------------------------------------------------- |
| `Abn`       | `abn`         | 11 digits and the ATO check digits                                   |
| `Acn`       | `acn`         | 9 digits and the ASIC check digit                                    |
| `Tfn`       | `tfn`         | 8 or 9 digits and the check digit                                    |
| `Bsb`       | `bsb`         | 6 digits. A BSB has no check digit, so this does not prove a branch exists |
| `Medicare`  | `medicare`    | 10 digits, or 11 with the reference number, and the check digit      |
| `Mobile`    | `au_mobile`   | An Australian mobile, written locally or with +61                    |
| `Postcode`  | `au_postcode` | A postcode Australia Post has allocated; `->in($state)` limits it to one state |

Spaces, hyphens and dots are ignored, so `51 824 753 556` and `51824753556` both pass. The check digits catch typos; they do not prove a number has been issued. Use an [ABR lookup](#abn-lookup) for that.

### Checking an ABN against the register

Three more rules look the ABN up on the Australian Business Register. They need an [ABR GUID](#abn-lookup).

```php
$request->validate([
    'company_name' => 'required|string',
    'abn' => 'required|abn_active|abn_matches:company_name',
]);
```

| Rule name                | Rule object                    | Checks                                                     |
| ------------------------ | ------------------------------ | ---------------------------------------------------------- |
| `abn_active`             | `(new Abn)->active()`          | The ABN is on the register and has not been cancelled      |
| `abn_matches:field`      | `(new Abn)->matches('field')`  | The ABN is registered to the name in another field         |

The name matches the registered entity name or any registered business name, ignoring case, punctuation and a company suffix. A sole trader, whom the register writes as `CITIZEN, JANE MARY`, matches `Jane Citizen`.

`abn_matches` fails when the other field is missing, empty or not a string. It is a consistency check against a public register, not proof that the person owns the business.

If the register cannot be reached, the rules fail with a "try again" message and the exception is reported. Set `ABR_WHEN_UNAVAILABLE=pass` to let the value through instead.

Each of these rules can call the register, so put `throttle` middleware on a public form that uses them.

To change the messages, publish the translations:

```bash
php artisan vendor:publish --tag=australia-lang
```

## Formatting and normalising

Each number has a class with `isValid()`, `normalise()` and `format()`. Store the normalised value and show the formatted one.

```php
use Wearepixel\Australia\Abn;
use Wearepixel\Australia\Bsb;
use Wearepixel\Australia\Mobile;

Abn::format('51824753556');          // '51 824 753 556'
Abn::normalise('51 824 753 556');    // '51824753556'
Bsb::format('062000');               // '062-000'
Mobile::normalise('0412 345 678');   // '+61412345678'
Mobile::format('+61412345678');      // '0412 345 678'
```

`format()` returns `null` for a value that is not valid.

## ABN lookup

Look a business up on the Australian Business Register. Register for a free GUID at [abr.business.gov.au/Tools/WebServices](https://abr.business.gov.au/Tools/WebServices) and set it:

```dotenv
ABR_GUID=
```

```php
use Wearepixel\Australia\Facades\Abr;

$business = Abr::lookup('51 824 753 556');

$business->entityName;             // 'AUSTRALIAN TAXATION OFFICE'
$business->entityType;             // 'Commonwealth Government Entity'
$business->businessNames;          // registered business names, often empty
$business->isActive();             // false for a cancelled ABN
$business->isRegisteredForGst();
$business->state();                // State::NSW
$business->nameMatches('Australian Taxation Office');
$business->addressMatches('NSW', '2640');
```

`nameMatches()` checks the registered name and every business name, ignoring case, punctuation and a company suffix, so `Acme` matches `ACME PTY LTD`. A sole trader matches with their given name first.

`lookup()` returns `null` when the ABN is not valid or the register holds nothing against it. It throws `Wearepixel\Australia\Abr\AbrException` when the register cannot be reached or rejects your GUID, so decide in your own code whether a lookup failure should block the form. Results are cached for 24 hours, and an ABN the register does not hold for 10 minutes.

## States and postcodes

```php
use Wearepixel\Australia\State;

State::fromPostcode('4000');        // State::QLD
State::fromName('new south wales'); // State::NSW
State::QLD->label();                // 'Queensland'
State::WA->timezone();              // 'Australia/Perth'
State::options();                   // ['NSW' => 'New South Wales', ...] for a select
```

`fromPostcode()` goes by Australia Post's allocated ranges. A handful of border postcodes cover localities in two states and resolve to the state the range belongs to.

## GST

Amounts are dollars, rounded to the cent.

```php
use Wearepixel\Australia\Gst;

Gst::on(100.00);        // 10.00  - GST to add to a GST-exclusive amount
Gst::add(100.00);       // 110.00
Gst::included(110.00);  // 10.00  - GST inside a GST-inclusive amount
Gst::remove(110.00);    // 100.00
```

## Financial and FBT years

```php
use Wearepixel\Australia\FbtYear;
use Wearepixel\Australia\FinancialYear;

$year = FinancialYear::current();

$year->label();          // '2026-27'
$year->startsOn();       // 1 July 2026, 00:00
$year->endsOn();         // 30 June 2027, 23:59:59
$year->contains($invoice->issued_at);
$year->previous();
$year->period();         // CarbonPeriod, for whereBetween or iterating

FinancialYear::containing($date);
FinancialYear::ending(2027);            // FY27
FinancialYear::quarterOf($date);        // BAS quarter, 1 for July to September

FbtYear::current();                     // 1 April to 31 March
```

"Current" is read in `Australia/Sydney` time, not your app timezone, so a server running in UTC rolls over at midnight on 1 July in Sydney. Change it with `AUSTRALIA_TIMEZONE`.

## Related

Generating a bank file? See [php-aba](https://github.com/joelwmale/php-aba) for ABA batch payment files.

## Testing

```bash
composer test
```

## Credits

Built and maintained by [Pixel](https://wearepixel.com.au), a Laravel agency in Brisbane, Australia.

## License

MIT
