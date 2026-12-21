<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

enum State: string
{
    case NSW = 'NSW';
    case VIC = 'VIC';
    case QLD = 'QLD';
    case SA = 'SA';
    case WA = 'WA';
    case TAS = 'TAS';
    case NT = 'NT';
    case ACT = 'ACT';

    /**
     * Australia Post's allocation. ACT sits first because its ranges are carved out of the NSW ones.
     */
    private const array POSTCODES = [
        'ACT' => [[200, 299], [2600, 2618], [2900, 2920]],
        'NSW' => [[1000, 2599], [2619, 2899], [2921, 2999]],
        'VIC' => [[3000, 3999], [8000, 8999]],
        'QLD' => [[4000, 4999], [9000, 9999]],
        'SA' => [[5000, 5999]],
        'WA' => [[6000, 6797], [6800, 6999]],
        'TAS' => [[7000, 7999]],
        'NT' => [[800, 999]],
    ];

    public function label(): string
    {
        return match ($this) {
            self::NSW => 'New South Wales',
            self::VIC => 'Victoria',
            self::QLD => 'Queensland',
            self::SA => 'South Australia',
            self::WA => 'Western Australia',
            self::TAS => 'Tasmania',
            self::NT => 'Northern Territory',
            self::ACT => 'Australian Capital Territory',
        };
    }

    public function timezone(): string
    {
        return match ($this) {
            self::NSW, self::ACT => 'Australia/Sydney',
            self::VIC => 'Australia/Melbourne',
            self::QLD => 'Australia/Brisbane',
            self::SA => 'Australia/Adelaide',
            self::WA => 'Australia/Perth',
            self::TAS => 'Australia/Hobart',
            self::NT => 'Australia/Darwin',
        };
    }

    /**
     * Accepts a code or a full name in any case: "qld", "Queensland".
     */
    public static function fromName(?string $name): ?self
    {
        $name = mb_strtolower(trim((string) $name));

        return array_find(
            self::cases(),
            fn (self $state) => mb_strtolower($state->value) === $name || mb_strtolower($state->label()) === $name,
        );
    }

    /**
     * The state a postcode is allocated to. A handful of border postcodes
     * cover localities in two states; those resolve to the allocated one.
     */
    public static function fromPostcode(string|int|null $postcode): ?self
    {
        $postcode = is_int($postcode) ? str_pad((string) $postcode, 4, '0', STR_PAD_LEFT) : trim((string) $postcode);

        if (preg_match('/^\d{4}$/', $postcode) !== 1) {
            return null;
        }

        foreach (self::POSTCODES as $state => $ranges) {
            foreach ($ranges as [$from, $to]) {
                if ((int) $postcode >= $from && (int) $postcode <= $to) {
                    return self::from($state);
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, string> Labels keyed by code, for a select input.
     */
    public static function options(): array
    {
        return array_column(
            array_map(fn (self $state) => ['code' => $state->value, 'label' => $state->label()], self::cases()),
            'label',
            'code',
        );
    }
}
