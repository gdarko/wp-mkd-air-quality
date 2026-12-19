=== MKD Air Quality – Macedonian Air Pollution Map & Index ===
Contributors: darkog
Tags: air quality, air pollution, macedonian, map, chart
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 2.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Live air quality from the Macedonian monitoring network: station cards, badges, maps, charts, rankings, clean air finder and AI bulletins.

== Description ==

MKD Air Quality shows the air your visitors breathe, from the 23 stations of the Macedonian national monitoring network, updated every hour. Every component is available as a **block**, a **shortcode** and an **Elementor widget**, in **Macedonian and English**.

= Components =

* **Station card**: the air quality index of one station on a gauge, its level (Good to Extremely poor), the main pollutant, the official health advice for the general population and for sensitive groups, and every measured pollutant.
* **Badge**: the smallest component, for local sites. The live level of one station or town as a small pill, or as inline text that fits in a header, a sidebar or a sentence, optionally linking to a page with the details.
* **Map**: every station on an OpenStreetMap map, coloured by level. Visitors can switch between the index and PM10, PM2.5, NO₂, O₃, SO₂ and CO, and open any station for its readings.
* **Chart**: a pollutant over a day, a week or a month at one or more stations, drawn over the coloured index bands so peaks read at a glance. Visitors can switch station, pollutant and period.
* **Ranking**: stations from the most to the least polluted, by the index or one pollutant, using the latest value or the average over a period.
* **Clean air**: where to go for clean air. The towns where the air is good or fair right now, with a strip of the last days so visitors can tell a reliably clean place from a lucky hour. "Nearest first" sorts them by distance from the visitor, in the browser only.
* **Bulletin**: a short written summary of the latest hour. Written by the plugin, or by your AI provider when you connect one (see below).

Past dates work everywhere: pick a day and the components show its daily averages.

Towns work wherever stations do: `Bitola` or `Битола` covers both Bitola stations, and a station card or badge for a town shows its most polluted station, so local sites never understate the pollution.

= The European Air Quality Index =

Since July 2025 the network reports the European Air Quality Index of the European Environment Agency, with six levels and official health advice. The plugin uses the levels the portal publishes for the latest hour, and the same bands for history and averages.

= Fast and light =

* Readings are synced in the background every hour and stored in their own database table, so pages never wait for the portal.
* The frontend script is the plugin's own, under 15 KB, with no jQuery and no other dependencies. The map library loads only on pages with a map.
* Components render on the server: the station card, ranking and bulletin are plain HTML and work without JavaScript.
* Light, dark and automatic colour schemes. Themes can restyle everything with a few CSS custom properties or override the templates.

= AI, the WordPress way =

* **Bulletin by AI**: if your site has an AI provider under Settings → Connectors (WordPress 7.0+), turn on "Write bulletins with AI". The bulletin is then written once an hour in your visitors' language, from the measurements only. Without a connector, the built-in summary is shown.
* **Abilities**: the plugin registers read-only abilities with the WordPress Abilities API (`mkdaiq/get-air-quality`, `mkdaiq/get-history`, `mkdaiq/rank-stations`, `mkdaiq/find-clean-air`, `mkdaiq/list-stations`), so AI assistants and agents connected to your site can answer questions like "Is it safe to go for a run in Bitola today?" or "Where can we go for clean air this weekend?" from real data.

= Shortcodes =

`[mkdaiq_station station="centar"]` – station card.
`[mkdaiq_badge station="Bitola"]` – badge. Add `style="inline"` to blend into text, `label="Air in Bitola"` and `link="/air/"` as needed.
`[mkdaiq_map pollutant="PM10"]` – map.
`[mkdaiq_chart stations="1,31,44" pollutant="PM25" period="week"]` – chart.
`[mkdaiq_rank pollutant="aqi" period="day" limit="10"]` – ranking.
`[mkdaiq_clean_air threshold="fair" days="7"]` – where the air is clean.
`[mkdaiq_bulletin]` – bulletin.

Stations can be given by id, by name in either alphabet (`Гази Баба`, `Gazi Baba`), by town (`Bitola`), by region (`Skopje`, `Western`, `Eastern`, also in Macedonian) or as `all`. Every option is listed, with a live preview and a copy button, under Settings → Air Quality → Shortcodes & blocks.

Shortcodes from version 1.x keep working, including the `unit`, `timemode`, `stations_selector`, `units_selector`, `type` and `order` attributes.

= External services =

This plugin connects to the following services. No personal data of your visitors is sent by the plugin itself.

1. **Air quality portal of the Ministry of Environment and Physical Planning** (https://air.moepp.gov.mk). Your server requests the list of stations, the latest hourly readings and historical readings from its public API: every hour in the background, when you load history in the settings, and when a visitor asks for a date older than the readings stored on your site. Only the station ids and dates are sent. The portal is run by the Macedonian government: https://air.moepp.gov.mk/
2. **OpenStreetMap tile servers** (https://tile.openstreetmap.org), only on pages with a map. Your visitors' browsers load the map images directly, which sends their IP address and browser details to the OpenStreetMap Foundation. Terms: https://osmfoundation.org/wiki/Terms_of_Use – Privacy policy: https://osmfoundation.org/wiki/Privacy_Policy – Tile usage policy: https://operations.osmfoundation.org/policies/tiles/. You can set another tile provider in the settings.
3. **Your AI provider**, only if you turn on AI bulletins. The plugin sends the latest measured values (station names, levels and concentrations; no visitor data) through the WordPress AI client to the provider you configured under Settings → Connectors, under that provider's terms.

= Not an official product =

This plugin is not affiliated with or endorsed by the Ministry of Environment and Physical Planning. Data © Macedonian Ministry of Environment and Physical Planning. For official information and alerts, see https://air.moepp.gov.mk/.

= Contribute and translate =

Development happens on GitHub: https://github.com/gdarko/wp-mkd-air-quality. Translations are welcome on https://translate.wordpress.org/projects/wp-plugins/wp-mkd-air-quality/.

== Installation ==

1. Install and activate the plugin from Plugins → Add New.
2. The plugin loads the stations and the last month of readings in the background. This takes a few seconds.
3. Add the "Air quality" blocks in the editor, the shortcodes anywhere, or the widgets from the "Air Quality" category in Elementor.
4. Optionally adjust the language, default station, colours and map under Settings → Air Quality.

== Frequently Asked Questions ==

= Where does the data come from? =

From the Macedonian national air quality monitoring network, operated by the Ministry of Environment and Physical Planning and published on https://air.moepp.gov.mk/. The plugin covers the Macedonian network only.

= How often is the data updated? =

The portal publishes a new reading every hour. The plugin syncs at twenty past each hour, and also catches up on its own if a page is viewed and the data is more than 75 minutes old. Settings → Air Quality → Data & status shows the last sync, and Tools → Site Health warns you if syncing stops.

= Why do some stations show "No data"? =

Stations sometimes stop reporting for maintenance, and not every station measures every pollutant. The plugin shows exactly what the network publishes.

= Can I show the plugin in Macedonian on an English site, or the other way round? =

Yes. Settings → Air Quality → Language for visitors switches station names, levels and health advice to Macedonian or English, whatever the site language is.

= How much does the database grow? =

About 6 MB per month of hourly readings for all stations. By default the plugin keeps three months (about 18 MB); older readings are removed every night. Choose one month, a year or forever in the settings.

= My site is about one town. Can I show only its air? =

Yes. Use the badge or the station card with your town, e.g. `[mkdaiq_badge station="Kumanovo"]`, and set it as the default station in the settings so every component starts there. Charts, rankings and the clean air list also accept a town or a region.

= How does "Nearest first" use the visitor's location? =

Only in the visitor's browser, and only after they click the button and allow it. The distances are calculated on their device; the location is never sent to your site or anywhere else. The button appears only on https sites and in browsers with location support.

= What counts as clean air? =

By default the levels Good and Fair of the European Air Quality Index, at every station of a town. You can require Good only or allow Moderate. The squares show each day's average.

= Does it work without JavaScript? =

The station card, badge, ranking, clean air list and bulletin do. The map and the chart need JavaScript; without it they show a list and a summary table instead.

= How do I change the look? =

Pick light, dark or automatic colours in the settings or per block. For more, override CSS custom properties such as `--mkdaiq-accent` and `--mkdaiq-radius` on `.mkdaiq`, or copy a template from the plugin's `templates` folder to `yourtheme/mkd-air-quality/`.

= Does the AI bulletin cost money? =

It uses the AI provider you connected under Settings → Connectors, so the provider's prices apply. The bulletin is written at most once an hour for each language and area shown on your site, and only when the setting is on.

== Screenshots ==

1. Station card with the index gauge, health advice and every pollutant.
2. Map of all stations, coloured by the air quality index.
3. A week of PM10 at four Skopje stations over the index bands.
4. Ranking of the most polluted stations and the bulletin.
5. Where the air is clean, sorted by distance from the visitor.
6. Badges for a town, as pills and inline in text.
7. Settings page.
8. Shortcode and block builder with a live preview.
9. Blocks in the editor.

== Changelog ==

= 2.0.1 =
* Fixed: themes that style post content through an ID or other strong selectors (news themes such as Zox News) no longer add bullets, indents, paragraph spacing or heading fonts inside the components.
* Improved: the station card fills its column; on wide columns the pollutants sit beside the verdict and advice.
* Improved: `station` works as well as `stations` in the map, ranking, bulletin and clean air shortcodes.

= 2.0.0 =
* Rebuilt from scratch for the new air quality portal (the old data service was shut down).
* European Air Quality Index with the official levels, colours and health advice.
* New station card, badge, clean air finder and bulletin components; redesigned map, chart and ranking.
* Towns work wherever stations do, in Macedonian and English.
* Blocks for the block editor and widgets for Elementor, alongside the shortcodes.
* Readings synced hourly and stored locally for fast pages; past dates load on demand.
* AI bulletins through WordPress Connectors and read-only abilities for AI agents.
* New settings page with a shortcode builder, live preview and data status.
* Own lightweight frontend script: no jQuery, no Chart.js; the map library loads only where needed.
* Light, dark and automatic colour schemes; overridable templates.
* Requires PHP 8.2 and WordPress 6.6 or newer.

= 1.1.2 =
* Updated readme
* Fix compatibility with PHP8
* Fix Javascript errors in admin UI

= 1.0.1 =
* Fix loading chart when the map shortcode is above the chart.

= 1.0.0 =
* Initial Version

== Upgrade Notice ==

= 2.0.1 =
The components keep their look in news themes with strong content styles, and the station card uses wide columns.

= 2.0.0 =
The data service used by 1.x was shut down; 2.0 brings the plugin back with the new national portal. Requires PHP 8.2+ and WordPress 6.6+. Your 1.x shortcodes keep working.
