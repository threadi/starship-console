# AGENTS.md

Instructions for AI agents working on this repository.

## Commands

```bash
composer install             # PHP packages (dev tools, autoloader, package for the settings)
composer dump-autoload       # after adding a class in app/: the autoloader is classmap-authoritative
composer phpstan             # PHPStan
vendor/bin/phpcs .           # WordPress Coding Standards
composer test-install        # WordPress test suite (once)
composer test                # PHPUnit
composer test-multisite      # PHPUnit in a multisite
npm i                        # WordPress Playground and Playwright
npm run test:e2e             # Playwright tests in WordPress Playground (tests/Playwright)
task release -- x.y.z        # checks and the release ZIP (bin/build-release.sh)
cd build && ant build        # the same with tests, version from build/build.properties
```

## Layout

| Path | Role |
|------|------|
| `style.css` | Theme headers; `Version` stays `@@VersionNumber@@` |
| `functions.php` | Bootstrap: autoloader (with a fallback without Composer), starts `Init` |
| `app/Theme/Init.php` | Initialization, translations, editor style, starts the features |
| `app/Theme/Assets.php` | CSS and script module on the front end, data for the script (own output before WordPress 6.7), removes elements that are switched off (`get_switchable_elements()`) |
| `app/Theme/Settings.php` | Settings under Appearance → Starship Console (`threadi/easy-settings-for-wordpress`), values for the front end |
| `app/Theme/Patterns.php` | Pattern category |
| `app/Theme/Extras.php` | Ship identity, block style "Mission date" and its clock ("stardate" in the code), alert levels (body classes), page transitions (`assets/css/view-transitions.css`); the switches are `Settings::EXTRAS` |
| `app/Theme/Site_Status.php` | Block bindings source `starship-console/site-status`; versions and updates only for `manage_options`; editor script `assets/js/site-status.js` (WordPress 6.7+) |
| `app/Theme/Legacy_Markup.php` | Current names for the CSS classes and variables in content saved with version 1.0.0 |
| `app/Theme/Helper.php` | Slug, version, URLs, paths |
| `theme.json`, `styles/`, `templates/`, `parts/`, `patterns/` | The block theme itself |
| `assets/css/console.css`, `assets/js/console.js` | Additional CSS (only what blocks cannot do), navigation, sounds, random numbers, extras in the browser (clock, red alert, search, read aloud, hum, status messages, easter eggs) |
| `languages/` | POT file and German translation (`de_DE.po`, `de_DE.mo`), not part of the release |
| `tests/data/` | Theme Unit Test Data (official test content, unchanged), used by `unit-test-data.spec.ts` and `.github/blueprints/unit-test-data.json` |
| `tests/Unit/`, `tests/Playwright/` | PHPUnit tests (also in a multisite) and browser tests; a new feature gets tests in both where it shows in the browser |

## Principles

- Use the features of blocks and theme.json as far as possible; additional CSS only for what blocks cannot do.
- All settings are in the option `starship_console_settings` (one option only, a rule of the theme directory). The names of the settings in it must stay compatible.
- Follow the requirements of the theme directory: https://make.wordpress.org/themes/handbook/review/required/ (no demo import, no own updates, no external requests, no functions of plugins).
- No names of brands, series, characters or fictional terms of a series in texts, names and comments. Only the tab "About & licenses" explains the origin of the design (tested).
- Without the Composer packages the theme must keep working with the default values of its settings.

## Coding conventions

- ABSPATH guard on PHP files; singletons via `get_instance()`; typed properties and return types.
- WordPress Coding Standards (`phpcs.xml.dist`), PHPStan level as configured in `phpstan.neon`.
- Every user-facing text translatable with the text domain `starship-console`, `translators:` comments for placeholders. Source texts are English.
- Every new hook gets a DocBlock. Prefix `starship_console_`.
- Changelog: every change in `changelog.md` under the next version (Added, Changed, Fixed).
- The version number in `style.css` and `readme.txt` stays `@@VersionNumber@@`; `bin/build-release.sh` sets it in the release.

## Tests

- PHPUnit with the WordPress test suite. `tests/bootstrap.php` links the theme into the theme directory of the test installation and activates it. Base class `tests/starshipConsoleTests.php` (mock for HTTP requests, users, script modules).
- One test class per class in `app/`, in `tests/Unit/Theme/`.
- `tests/Unit/Theme/Translations.php` checks that the POT file contains every text of the code and that the German translation is complete: regenerate the language files after changing texts.
- Each fixed problem gets a test which fails without the fix.

## Do not

- Delete anything without asking the author first.
- Edit `vendor/` by hand.
- Ship `AGENTS.md`, `tests/`, `bin/`, `build/` or the dev packages in the theme ZIP: `bin/build-release.sh` lists the shipped paths explicitly.
- Rename the release asset `starship-console.zip`: the Playground demo and version 1.0.0 (update check) download it.
- Put a PHP file without pattern headers into `patterns/`: WordPress registers every PHP file there as a pattern.
