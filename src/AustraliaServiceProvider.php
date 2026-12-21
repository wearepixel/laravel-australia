<?php

declare(strict_types=1);

namespace Wearepixel\Australia;

use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator;
use WeakMap;
use Wearepixel\Australia\Abr\AbrClient;
use Wearepixel\Australia\Rules\Abn as AbnRule;

final class AustraliaServiceProvider extends ServiceProvider
{
    /** Rule names usable in a pipe-delimited rule string, with the translation key each one reports. */
    private const array STRING_RULES = [
        'abn' => 'abn',
        'acn' => 'acn',
        'tfn' => 'tfn',
        'bsb' => 'bsb',
        'medicare' => 'medicare',
        'au_mobile' => 'mobile',
        'au_postcode' => 'postcode',
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/australia.php', 'australia');

        $this->app->singleton(AbrClient::class, fn ($app) => new AbrClient(
            $app->make(Factory::class),
            $app['cache']->store(),
            (array) $app['config']->get('australia.abr', []),
        ));
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'australia');

        $this->callAfterResolving('validator', function (ValidationFactory $validator): void {
            foreach (self::STRING_RULES as $rule => $message) {
                $validator->extend(
                    $rule,
                    fn (string $attribute, mixed $value): bool => self::passes($message, $value),
                    trans("australia::validation.{$message}"),
                );
            }

            $this->registerAbnRegisterRules($validator);
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/australia.php' => config_path('australia.php')], 'australia-config');
            $this->publishes([__DIR__.'/../lang' => $this->app->langPath('vendor/australia')], 'australia-lang');
        }
    }

    /**
     * abn_active and abn_matches:field can fail for several reasons, so the message is taken from the rule
     * object. Failures are held against the validator so nothing outlives the request in a long-running worker.
     */
    private function registerAbnRegisterRules(ValidationFactory $validator): void
    {
        $rules = [
            'abn_active' => fn (array $parameters): AbnRule => (new AbnRule)->active(),
            'abn_matches' => fn (array $parameters): AbnRule => (new AbnRule)->matches((string) ($parameters[0] ?? '')),
        ];

        foreach ($rules as $name => $rule) {
            $failures = new WeakMap;

            $validator->extendDependent($name, function (string $attribute, mixed $value, array $parameters, Validator $validator) use ($rule, $failures): bool {
                $failure = $rule($parameters)->setValidator($validator)->failure($attribute, $value);

                if ($failure !== null) {
                    $failures[$validator] = [...($failures[$validator] ?? []), $attribute => $failure];
                }

                return $failure === null;
            });

            $validator->replacer($name, function (string $message, string $attribute, string $ruleName, array $parameters, Validator $validator) use ($failures, $name): string {
                if (isset($validator->customMessages["{$attribute}.{$name}"]) || isset($validator->customMessages[$name])) {
                    return $message;
                }

                [$key, $replace] = ($failures[$validator] ?? [])[$attribute] ?? ['abn', []];

                return trans("australia::validation.{$key}", ['attribute' => $validator->getDisplayableAttribute($attribute), ...$replace]);
            });
        }
    }

    private static function passes(string $check, mixed $value): bool
    {
        return match ($check) {
            'abn' => Abn::isValid($value),
            'acn' => Acn::isValid($value),
            'tfn' => Tfn::isValid($value),
            'bsb' => Bsb::isValid($value),
            'medicare' => Medicare::isValid($value),
            'mobile' => Mobile::isValid($value),
            'postcode' => (is_string($value) || is_int($value)) && State::fromPostcode($value) !== null,
        };
    }
}
