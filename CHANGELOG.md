# Changelog

## 1.0.2 - 2027-01-01

- Updated `egulias/email-validator`, `league/commonmark`, `nesbot/carbon` and `nette/utils` in the package's own development and CI, to clear published security advisories. The package's code has not changed. Your app has its own copies through Laravel: run `composer update egulias/email-validator league/commonmark nesbot/carbon nette/utils` to update them.

## 1.0.1 - 2026-12-23

- Updated `league/commonmark` to 2.11.1 in the package's own development and CI, for GHSA-3jp3-hwvj-8g9p. The package's code has not changed. Your app has its own copy through Laravel: run `composer update league/commonmark` to update it.

## 1.0.0 - 2026-12-21

- Validation rules for ABN, ACN, TFN, BSB, Medicare cards, mobiles and postcodes, as rule objects and rule names.
- `abn_active` and `abn_matches:field` rules that check an ABN against the Australian Business Register.
- `Abr::lookup()` with name and address matching.
- `State` enum with labels, timezones and postcode lookup.
- `Gst`, `FinancialYear` and `FbtYear`.
