# Starship Console

## About

This repository provides the WordPress block theme _Starship Console_: every page appears on the
front end as a spaceship console, with a look known from popular science fiction series: elbows, bars and pill-shaped
navigation. The frame is built from core blocks and can be edited in the Site Editor.
The companion plugin _Starship Console Admin_ gives the dashboard the same look.

▶️ [Demo in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/threadi/starship-console/master/.github/blueprints/demo.json) –
opens the website with the theme and its demo content, logged in as `admin`.
The demo installs the latest release from GitHub, so it works as soon as a release exists.
The Blueprint is in `.github/blueprints/demo.json`, its content in `.github/blueprints/demo-content.php` (also used by the browser tests, not part of the theme).

The repository is the basis for the release ZIP. It can also run as a theme as it is
for development, after the steps below.

## Usage

After checkout go through the following steps:

### By hand

1. `composer install`
2. after that the theme can be activated in WordPress (6.6 or later, PHP 8.2).

Settings: **Appearance → Starship Console**. Without `composer install` the theme works with the
default values of its settings and shows a notice in the dashboard.

### Using ant

1. copy _build/build.properties.dist_ to _build/build.properties_.
2. modify the _build/build.properties_ file - note the comments in the file.
3. execute the following command in _build/_: `ant init`
4. after that the theme can be activated in WordPress.

### Using Taskfile

1. Run this command: `task prepare`
2. after that the theme can be activated in WordPress.

## Structure

- `theme.json` – colors, font, frame sizes (`settings.custom.starship`)
- `templates/`, `parts/` – frame built from core blocks
- `styles/` – style variations; `styles/blocks/` – block styles
- `patterns/` – patterns (including hidden ones that hold translatable template text)
- `assets/css/console.css` – additional CSS (only what blocks cannot do)
- `assets/js/console.js` – navigation (rearrange), sounds (Web Audio API), random numbers
- `app/Theme/` – the PHP code of the theme (`functions.php` only loads it):
  - `Init.php` – initialization, translations, editor style
  - `Assets.php` – CSS and script on the front end, data for the script, sound toggle
  - `Settings.php` – theme settings with `threadi/easy-settings-for-wordpress`
  - `Patterns.php` – pattern category
  - `Site_Status.php` – block bindings source with live values for the pattern "Console status panel (live)"
  - `Extras.php` – ship identity, mission date ("stardate" in the code; block style and clock), alert levels, page transitions
  - `Legacy_Markup.php` – current names for CSS classes in content saved with version 1.0.0
- `languages/` – POT file and German translation

## Checks and tests

```bash
composer phpstan            # PHPStan (level in phpstan.neon)
vendor/bin/phpcs .          # WordPress Coding Standards
vendor/bin/phpcbf .         # fix what can be fixed automatically
composer test-install       # install the WordPress test suite (once, needs a MySQL database)
composer test               # PHPUnit
composer test-multisite     # PHPUnit in a multisite (includes tests/Unit/Theme/Multisite.php)
composer test-coverage      # PHPUnit with code coverage (needs PCOV)
npm i                       # WordPress Playground and Playwright (once)
npx playwright install chromium   # browser for the Playwright tests (once)
npm run test:e2e            # browser tests in WordPress Playground (tests/Playwright)
```

The same checks run in the GitHub Action "Testing" for every pull request and push to `master`:
PHPUnit with PHP 8.2 to 8.6, against WordPress 6.6 (the oldest supported version) and in a
multisite; Playwright with the latest WordPress and with WordPress 6.6.

### Browser tests

The Playwright tests start WordPress in Playground with this theme and check what PHPUnit cannot
see: the frame on the front end, the navigation without dropdowns, the sounds and the sound toggle,
the random numbers, the readability of the navigation and the settings page. Environment variables:

- `STARSHIP_PLAYGROUND_WP` – WordPress version, e.g. `6.6` (default: latest).
- `STARSHIP_PLAYGROUND_WP_DIR` – a local WordPress directory instead of a download (e.g. without internet access).
- `STARSHIP_PLAYGROUND_THEME_DIR` – test another directory, e.g. a release in `dist/starship-console`.
- `STARSHIP_CHROME_PATH` – use an installed Chrome instead of the browser of Playwright.

### Theme Unit Test Data

`tests/data/themeunittestdata.wordpress.xml` is the official test content for themes, see `tests/data/README.md`.
`tests/Playwright/unit-test-data.spec.ts` imports it into an own WordPress and opens every post and page in two widths.
To look at the content yourself, with its images (needs internet access), run in this directory:

```bash
npx @wp-playground/cli server --blueprint=.github/blueprints/unit-test-data.json --mount=.:/wordpress/wp-content/themes/starship-console
```

The GitHub Action "Build release zip" runs these tests with the zip of the release before it is published.

## Release

All ways use `bin/build-release.sh`, so they create the same release ZIP as the GitHub Action
"Build release zip". Only the GitHub Action also runs Theme Check and the smoke test in WordPress Playground.

### From local environment with ant

1. set the version number in _build/build.properties_.
2. execute the following command in _build/_: `ant build` (with tests and checks) or `ant release-zip` (without).
3. after that you will find the zip file `starship-console_<version>.zip` in the release directory.

Ant must not run as root. `ant build` needs a MySQL database for the tests, see `composer test-install-during-build`.

### From local environment with Taskfile

1. execute the following command in the main directory: `task release -- 1.0.0` - adjust the version number.
2. after that you will find a zip file in the release directory, which could be used in WordPress to install it.

### On GitHub

1. Add a section for the version to `changelog.md`.
2. Push a tag with the version number, e.g. `1.0.0`.
3. The GitHub Action "Build release zip" creates the ZIP (with Theme Check, a smoke test and the
   browser tests in WordPress Playground) and publishes the release with the notes from `changelog.md`.

## Updates

The theme is distributed via the WordPress theme directory, which also provides the updates. It therefore has no
`Update URI` and no update check of its own.

## Hooks

- `starship_console_enqueue_styles_and_scripts` – used by the settings package; the theme loads its scripts on the settings page under Appearance.

## Translations

The texts are in English. The POT file and the German translation (`de_DE.po`, `de_DE.mo`) are in
`languages/`. Update the POT file with `wp i18n make-pot . languages/starship-console.pot`.

These files are not part of the release: translations are managed on translate.wordpress.org and WordPress
installs them as language packs.

## License

GPL-3.0-or-later, see `LICENSE`. The font Antonio is licensed under the
SIL Open Font License 1.1 (`assets/fonts/OFL.txt`).
