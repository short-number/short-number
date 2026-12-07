# Release Notes

## v5.0.0 (2026-12-07)

[Upgrade from `4.x` to `5.x` guide](https://short-number.serhiicho.com/5.x/upgrade).

- ✨ BREAKING CHANGE! `Number::short()` now accepts a per-call language, and `configureOnce()` locks `Lang::set()`, `Lang::register()`, `Lang::extend()`, `Lang::overwrite()`, `Lang::setOverwrites()` and `Lang::resetToDefaults()`, so language no longer leaks between requests in long-running workers like Octane. Read more in the [Upgrade Guide](https://short-number.serhiicho.com/5.x/upgrade). Closes [#64](https://github.com/short-number/short-number/issues/64) by [@SerhiiCho](https://github.com/SerhiiCho).
- ✨ BREAKING CHANGE! `Lang::set()` now only selects registered languages. Use `Lang::register()` to add or override a language formula, `Lang::extend()` to register a language based on an existing one with custom suffixes, and `Lang::overwrite()` or `Lang::setOverwrites()` to customize suffixes.
- 🔧 BREAKING CHANGE! Dropped support for PHP 8.2 and lower. Use PHP 8.3 or higher.
- 🔧 BREAKING CHANGE! Replace deprecation warnings with actual exception. Closes [#69](https://github.com/short-number/short-number/issues/69) and [#60](https://github.com/short-number/short-number/issues/60) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🔧 BREAKING CHANGE! Removed deprecated `LargeNumberException.php` since it wasn't used by anything. Closes [#74](https://github.com/short-number/short-number/issues/74) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🔧 BREAKING CHANGE! `Lang::setOverwrites()` now rejects unregistered languages with `LanguageNotFoundException`, and rejects unknown suffixes with `InvalidArgumentException`. In `4.x` it accepted both.
- 🔧 BREAKING CHANGE! Unregistered languages now throw `LanguageNotFoundException`, which extends `RuntimeException`, instead of `InvalidArgumentException`. Existing `catch (InvalidArgumentException)` blocks no longer catch them.
- 🔧 BREAKING CHANGE! `Lang::set()` no longer accepts a second argument and throws `BadMethodCallException` when one is passed. Use `Lang::overwrite()` or `Lang::setOverwrites()` to customize suffixes.
- 🔧 BREAKING CHANGE! Removed `Number::singleton()` method.
- 🔧 Replace `symfony/polyfill-mbstring` dependency with `mbstring` PHP extension. Closes [#71](https://github.com/short-number/short-number/issues/71) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🔧 `Lang::resetToDefaults()` now also clears languages registered with `Lang::register()` and `Lang::extend()`.
- 🔧 `MissingRuleException` now extends `ShortNumberException` instead of just `Exception`.

## v4.8.0 (2026-12-03)

- ✨ `Number::short()` now formats every PHP int, including 19-digit numbers up to `PHP_INT_MAX`, instead of throwing `LargeNumberException`. `LargeNumberException` is never throws and this class will be deleted in `v5.0.0` by [this request](https://github.com/short-number/short-number/issues/74). Closes [#47](https://github.com/short-number/short-number/issues/47) and [#51](https://github.com/short-number/short-number/issues/47) by [@SerhiiCho](https://github.com/SerhiiCho) and [@iyazici00](https://github.com/iyazici00).
- ✨ `FormulaRule` now rejects `integerDigits` greater than `inputDigits` and `significantDigits` below 1, `Config` triggers a deprecation notice for negative `decimals` and will throw in `v5.0.0`, and the shortening threshold no longer relies on the first rule being the smallest one. Added tests that every built-in set is sorted by `inputDigits` and has no duplicates. Closes [#48](https://github.com/short-number/short-number/issues/48) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🔧 Update Dockerfile from PHP 8.1 to PHP 8.5. Closes [#53](https://github.com/short-number/short-number/issues/53) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🔧 Remove empty constructor from `SetLoader` class. Closes [#56](https://github.com/short-number/short-number/issues/56) by [@SerhiiCho](https://github.com/SerhiiCho).
- 📃 Update library description inside `composer.json`. Closes [#50](https://github.com/short-number/short-number/issues/50) by [@SerhiiCho](https://github.com/SerhiiCho).
- 📃 Improve `README.md` file. Closes [#49](https://github.com/short-number/short-number/issues/49) by [@SerhiiCho](https://github.com/SerhiiCho).
- 📃 Update `.gitattributes` file to include more patterns. Closes [#52](https://github.com/short-number/short-number/issues/52) by [@SerhiiCho](https://github.com/SerhiiCho).

## v4.7.1 (2026-12-02)

- 🐛 Chinese numbers in the `万亿` tier no longer show a trailing `.0`, so `1000000000000` formats as `1万亿` instead of `1.0万亿`. Closes [#63](https://github.com/short-number/short-number/issues/63) by [@SerhiiCho](https://github.com/SerhiiCho).
- 📃 Fixed typo in a doc block comment. Closes [#55](https://github.com/short-number/short-number/issues/55) by [@iyazici00](https://github.com/iyazici00).
- 🐛 `Config::decimals` now keeps a fixed number of fractional digits by padding with zeros, so `1234` with `decimals: 4` formats as `1.2340k` instead of `1.234k`. Closes [#61](https://github.com/short-number/short-number/issues/61) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🐛 Added `symfony/polyfill-mbstring` as a dependency, so `upperCase` no longer crashes on PHP builds without the `mbstring` extension. In `v5.0.0` it will be replaced with composer require mbstring option by [this issue](https://github.com/short-number/short-number/issues/71). Closes [#62](https://github.com/short-number/short-number/issues/62) by [@SerhiiCho](https://github.com/SerhiiCho).

## v4.7.0 (2026-12-02)

- 🐛 `Lang::set()` now accepts locale variants such as `ru-RU`, `en_US` and `RU`, normalizing them to their two-letter language code. Before, `ru-RU` with overwrites silently produced English output. Closes [#59](https://github.com/short-number/short-number/issues/59) by [@SerhiiCho](https://github.com/SerhiiCho).
- ✨ `Lang::set()` now checks the language code right away. Malformed codes fall back to English with a deprecation notice instead of failing later on the first `Number::short()` call, and will throw `InvalidArgumentException` in v5.0.0. Closes [#65](https://github.com/short-number/short-number/issues/65) by [@SerhiiCho](https://github.com/SerhiiCho).

## v4.6.1 (2026-12-02)

- 🐛 Stopped caching the English fallback set under an unknown language code, so `Lang::set('xx')` without overwrites always throws `InvalidArgumentException` instead of working only when an earlier call with overwrites populated the cache. Closes [#57](https://github.com/short-number/short-number/issues/57) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🐛 CI now runs checks on all PHP versions. Before, it was running all of them only on the same version. Closes [#58](https://github.com/short-number/short-number/issues/58) by [@SerhiiCho](https://github.com/SerhiiCho).

## v4.6.0 (2026-11-28)

- ✨ Allow dynamic languages via `Lang::set` with overwrites by falling back to English rules when no set file exists. Now you can dynamically add any language with `Lang::set('xx', $overwrites)`. Closes [#31](https://github.com/short-number/short-number/issues/31) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🐛 Fixed suffix overwrite replacement order so later overwrites no longer change text inserted by earlier ones. Closes [#32](https://github.com/short-number/short-number/issues/32) by [@SerhiiCho](https://github.com/SerhiiCho).
- 📃 Documented `LargeNumberException` and supported range for `Number::short()`. Closes [#38](https://github.com/short-number/short-number/issues/38) by [@SerhiiCho](https://github.com/SerhiiCho).

## v4.5.1 (2026-11-28)

- 🔧 Update description in composer.json file.

## v4.5.0 (2026-11-28)

- ✨ Added `Number::configureOnce()` to lock the configuration for the process lifetime, so long-running workers cannot change it between requests. Changing the language is still allowed. Closes [#37](https://github.com/short-number/short-number/issues/37) by [@SerhiiCho](https://github.com/SerhiiCho).

## v4.4.5 (2026-11-28)

- 🐛 Aligned Japanese and Chinese compact formatting with CLDR. Closes [#35](https://github.com/short-number/short-number/issues/35) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🔧 Replaced abbreviation formula tuples with `FormulaRule` objects.
- 🐛 Avoided integer overflow when shortening `PHP_INT_MIN`. Closes [#33](https://github.com/short-number/short-number/issues/33) by [@SerhiiCho](https://github.com/SerhiiCho).
- 🐛 Reject unsupported language codes before loading a set, preventing path traversal. Closes [#30](https://github.com/short-number/short-number/issues/30) by [@SerhiiCho](https://github.com/SerhiiCho).

## v4.4.4 (2026-11-21)

- 🐛 Passing an empty array to `Lang::set` as the second arguments clears all custom overwrites. Closes [#36](https://github.com/short-number/short-number/issues/36) by [@OpenDeernet](https://github.com/OpenDeernet).
- 🐛 Corrected wrong suffixes for Russian and Ukrainian languages. Closes [#34](https://github.com/short-number/short-number/issues/34) by [@ElectLive](https://github.com/ElectLive).

## v4.4.3 (2026-11-18)

- 🔧 Moved from Codeberg to GitHub.

## v4.4.2 (2026-10-04)

- 🔧 Version tag fix.

## v4.4.1 (2026-10-04)

- 🔧 Change docs URL to short-number.serhiicho.com.

## v4.4.0 (2026-08-10)

- ✨ Moved from GitHub to Codeberg.

## v4.3.0 (2025-11-27)

- ✨ Added support for `PHP 8.5`.

## v4.2.0 (2025-06-18)

- ✨ Added Container engine support to the project
- 🔧 Fixed GitHub actions file

## v4.1.0 (2025-01-02)

- ✨ Added ability to configure the output by calling `Number::configure` method with an instance of `Config` class. Follow [docs](https://short-number.serhiicho.com/4.x/configurations/output.html) for more information.

## v4.0.0 (2024-12-17)

> [Upgrade from 3.x to 4.x Guide](https://short-number.serhiicho.com/4.x/upgrade)

- Breaking Changes
  - ⚠️ Deleted `Serhii\ShortNumber\Rule` class
  - ⚠️ Rename `conv` method to `short`
  - ⚠️ Changed the way you overwrite translations with `Lang::set()` method
  - ⚠️ Changed the way you define overwrites in `Lang::set` method
- Other Changes
  - Added support for Chinese language 🇨🇳
  - Added support for Japanese language 🇯🇵
  - Rewrite the codebase to make it more extendable
  - Added `resetToDefaults` method to `Lang` class to reset overwrites and the language to default
  - Added `current` method to `Lang` class to get the current language
  - Added `getOverwrites` and `setOverwrites` methods to `Lang` class to get and set overwrites
  - Increased number limit to quadrillions. This is the highest number supported now `999,999,999,999,999,999`

## v3.0.9 (2024-11-01)

- Typo in `README.md` file

## v3.0.8 (2024-11-01)

- Update `composer.json` file
- Move repo to a new organization `short-number/short-number`

## v3.0.7 (2024-09-08)

- Remove not working badge from `README.md` file
- Update composer dev packages to the latest versions
- Remove backslashes from each native PHP function in the codebase

## v3.0.6 (2024-03-07)

- Fixed typos in `CHANGELOG.md` file
- Updated `README.md` file by adding a badge and LICENSE section

## v3.0.5 (2024-03-06)

- Code refactoring
- Moved scripts from `Makefile` to `composer.json` file
- Updated PHPStan to the latest version

## v3.0.4 (2023-11-14)

- Added support for `PHP 8.3`

## v3.0.3 (2023-09-07)

- Renamed master branch to main
- Added support for `PHP 8.2`
- Installed Laravel Pint package
- Formatted code with Laravel Pint
- Added Pint checks to GitHub actions

## v3.0.2 (2022-01-27)

- Removed section in docs that is not relevant

## v3.0.1 (2022-01-27)

- Added link to `README.md` that shows example of usage
- Fixed bug with default English language. It didn't default to English when language is not set

## v3.0.0 (2022-01-27)

- Added `CHANGELOG.md` file
- Removed ability to pass option `Option::UPPER` as the second argument to `conv` method
- Added support for `PHP 8.1`
- Added `.gitattributes` to exclude `Makefile`
- Improved documentation
- Removed support for `PHP 7.1`

## v2.0.3 (2021-03-16)

- Added support for php 8 in `composer.json` file

## v2.0.2 (2020-12-06)

- Added PHPStan package
- Added phpcs fixer package
- Added ability to overwrite any amount of fields, not just 4 fields
- Code refactoring

## v2.0 (2020-12-05)

- Renamed `Conv` class to `Number`
- Renamed `short()` method to `trans()`
- Added support for Ukrainian language
- Added easy way to contribute new language support
- Improved documentation
- Added `CONTRIBUTE.md` file with instructions how to contribute language support
- Fixed bug when you couldn't convert negative numbers
- Added ability to overwrite translations by passing array to `Lang::set()` method as the second argument
- Changed string options with constants
- Changed default case to lowercase instead of uppercase
- Added more tests
- Added php8 to GitHub actions CI

## v1.1.1 (2020-11-17)

- Added MIT license

## v1.1 (2019-12-31)

- Changed namespace for tests

## v1.0.1 (2019-12-16)

- Changed first parameter type in `short()` method in `Conv.php`

## v1.0 (2019-12-16)

- First version release
