#!/usr/bin/env bash
#
# Collects the files of a release and creates the release zip.
#
# Used by the GitHub Action "Build release zip" and by "task build_zip", so both create the same zip.
#
# Usage:
#   bin/build-release.sh prepare              Install the PHP packages for the release (without dev packages)
#                                             and generate the release autoloader.
#   bin/build-release.sh collect <version>    Copy the files of the release to dist/<slug> and set the version number.
#   bin/build-release.sh zip <file>           Create the zip <file> from dist/<slug>.
#   bin/build-release.sh restore              Install the dev packages again and remove dist (for local builds after "prepare").
#

set -euo pipefail

# the name of the theme folder in the zip.
SLUG="${RELEASE_SLUG:-starship-console}"

# always work in the root directory of the theme.
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

DIST="dist/${SLUG}"

# the composer binary.
# (not named "COMPOSER", as composer uses this variable for the name of the composer.json)
COMPOSER_CMD="${COMPOSER_BIN:-composer}"

error() {
  echo "Error: $1" >&2
  exit 1
}

prepare() {
  "$COMPOSER_CMD" install --no-dev --no-scripts --no-interaction --no-progress
  "$COMPOSER_CMD" dump-autoload -oa --no-dev
}

collect() {
  local version="${1:-}"
  if [[ ! "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.]+)?$ ]]; then
    error "'$version' is not a version number like 0.4.0 or 0.4.0-beta.1."
  fi

  # start with an empty directory.
  rm -rf "dist/${SLUG:?}"
  mkdir -p "$DIST"

  # only what is listed here ends up in the zip. Nothing is deleted from the theme directory.
  # rsync stops with an error if one of these paths does not exist.
  # vendor/composer/tmp-* are leftovers of interrupted downloads of composer, *~ are backup files.
  # vendor contains the package for the settings (threadi/easy-settings-for-wordpress).
  rsync -aR --exclude='.*' --exclude='node_modules/' --exclude='/vendor/composer/tmp-*' --exclude='*~' \
    style.css functions.php theme.json screenshot.png readme.txt LICENSE composer.json \
    app assets languages parts patterns styles templates \
    vendor \
    "$DIST/"

  # the package for the settings must be in the release.
  if [ ! -f "$DIST/vendor/threadi/easy-settings-for-wordpress/composer.json" ]; then
    error "vendor/threadi/easy-settings-for-wordpress is missing - run \"bin/build-release.sh prepare\" before."
  fi

  # the release must not contain dev packages (e.g. from a "composer install" with dev packages).
  for PACKAGE in phpstan squizlabs wp-coding-standards phpunit yoast; do
    if [ -d "$DIST/vendor/$PACKAGE" ]; then
      error "vendor/$PACKAGE is a dev package - run \"bin/build-release.sh prepare\" before."
    fi
  done

  # no file of the theme is this large: such a file is a leftover (e.g. a download) and must not be in the release.
  LARGE_FILES=$(find "$DIST" -type f -size +2M)
  if [ -n "$LARGE_FILES" ]; then
    error "These files are larger than 2 MB and would end up in the release:
$LARGE_FILES"
  fi

  # set the version number - in the copy only. "-i.bak" works with GNU and BSD sed (macOS).
  sed -i.bak "s/@@VersionNumber@@/${version}/g" "$DIST/style.css" "$DIST/readme.txt"
  rm -f "${DIST:?}/style.css.bak" "${DIST:?}/readme.txt.bak"
}

create_zip() {
  local target="${1:-}"
  [ -n "$target" ] || error "No zip file given."
  [ -d "$DIST" ] || error "$DIST does not exist - run \"bin/build-release.sh collect <version>\" before."

  # get the absolute path of the zip, as zip runs in the dist directory.
  mkdir -p "$(dirname "$target")"
  target="$(cd "$(dirname "$target")" && pwd)/$(basename "$target")"

  rm -f "${target:?}"
  (cd dist && zip -rqX "$target" "$SLUG")
  echo "Created $target"
}

restore() {
  # remove the collected files: the zip is created and PHPCS would find all classes twice.
  rm -rf "${ROOT:?}/dist"

  # install the dev packages again.
  "$COMPOSER_CMD" install --no-interaction --no-progress
}

case "${1:-}" in
  prepare) prepare ;;
  restore) restore ;;
  collect) collect "${2:-}" ;;
  zip) create_zip "${2:-}" ;;
  *) error "Usage: $0 prepare | collect <version> | zip <file> | restore" ;;
esac
