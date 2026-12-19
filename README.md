# MKD Air Quality

Live air quality from the Macedonian national monitoring network for WordPress: station cards, badges, maps, charts, rankings, a clean air finder and AI bulletins as blocks, shortcodes and Elementor widgets, in Macedonian and English.

[WordPress.org](https://wordpress.org/plugins/wp-mkd-air-quality/) · [Translate](https://translate.wordpress.org/projects/wp-plugins/wp-mkd-air-quality/) · Data: [air.moepp.gov.mk](https://air.moepp.gov.mk/)

## Requirements

PHP 8.2+, WordPress 6.6+. AI bulletins need WordPress 7.0+ with a provider under Settings → Connectors; abilities need WordPress 6.9+.

## Architecture

```
src/
  Api/           PortalClient: the public JSON API of air.moepp.gov.mk
  Data/          Schema (own table), Sync (WP-Cron), repositories, AirQuality read model, CleanAir finder
  Cache/         ResponseCache: transients keyed by a data version bumped on every sync
  Domain/        Level, Pollutant, Period, Interval (enums), Station, Reading, Snapshot, Series
  View/          The shared view layer: Component, Schema/Field/Props, Templates, Assets
    Components/  StationCard, Badge, Map, Chart, Rank, CleanAirList, BulletinCard
  Integrations/  Thin adapters over the view layer: Shortcodes, Blocks, Elementor
  Rest/          mkdaiq/v1: public stations/snapshot/series, admin status/sync/backfill/purge/render
  Ai/            Abilities API registration and the bulletin writer (WordPress AI client)
  Admin/         Settings page (React) and Site Health test
templates/       Server templates, overridable in yourtheme/mkd-air-quality/
assets/src/      TypeScript: frontend (no dependencies; Leaflet lazy-loaded), admin, editor
```

Every component declares its options once, in a schema (`View\Field`). Shortcode attributes (including the 1.x names), block attributes and sidebar controls, Elementor controls and the settings page builder are all generated from it.

Data flow: an hourly cron job stores the latest hour (with the portal's official index levels) in an option and the last two days of hourly readings in `{prefix}mkdaiq_measurements`. Components read from there; dates older than the retention period are fetched from the portal on demand, cached for a week and rate limited.

## Development

```sh
npm install && npm run build      # or: npm start
composer install
composer lint                     # WordPress coding standards
composer analyse                  # PHPStan level 6
npm run typecheck                 # TypeScript
php bin/generate-stations.php     # refresh the bundled station list
```

A Docker based WordPress for development lives one level up (`~/Projects/wp`, `make setup`).

Stations group into places (towns; Skopje's municipalities are Skopje) through `Station::place()`. Every station reference accepts a town, and the station card and badge show a town's most polluted station.

## Translations

`languages/` holds the POT and a bundled Macedonian translation, used when the "Language for visitors" setting differs from the site language or before the translate.wordpress.org language pack is installed. After changing strings:

```sh
npm run build
wp i18n make-pot . languages/wp-mkd-air-quality.pot --exclude=node_modules,vendor,tests,tools,bin,assets/src
# update languages/wp-mkd-air-quality-mk_MK.po (Poedit, or msgmerge), then:
wp i18n make-mo languages/wp-mkd-air-quality-mk_MK.po languages
wp i18n make-php languages/wp-mkd-air-quality-mk_MK.po languages
wp i18n make-json languages/wp-mkd-air-quality-mk_MK.po languages
```

The POT must be made from the built JavaScript (`assets/build`), not the TypeScript sources, so the JSON file names match the shipped scripts. Macedonian terms follow the WordPress core mk_MK glossary (Подесувања, Поврзувачи, Зачувај промени).

## Releases

Push a tag `vX.Y.Z` to build, attach the zip to a GitHub release and deploy to WordPress.org. `vX.Y.Z-rc.N` deploys an SVN tag only; `-alpha`, `-beta`, `-test` make a GitHub pre-release only. See `.github/workflows/`.

## License

GPL-2.0-or-later. The Macedonian flag in the listing banner is a national symbol in the public domain. Bundles [Leaflet](https://leafletjs.com/) (BSD-2-Clause) and a country outline from [Natural Earth](https://www.naturalearthdata.com/) (public domain).
