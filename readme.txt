=== Juntavio Events ===
Tags:              events, calendar, block, shortcode, juntavio
Requires at least: 6.8
Tested up to:      7.1
Requires PHP:      8.0
Stable tag:        1.0.0
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Display events from the Juntavio city API as a block and shortcode, with cached API requests.

== Description ==

Juntavio Events shows the upcoming events of your Juntavio city on any page, as a Gutenberg block or with the `[juntavio_events]` shortcode.

* Responsive event grid with images, dates, locations, category pills and a "Free" badge.
* Optional single-event detail page with the full description, map link and external link.
* Optional visitor filters (categories, date, free only) shown above the grid.
* Editor controls for number of events, date range, sort order, categories, locale, columns and excerpt length.
* All API requests run on the server. Your API key is never sent to the browser.
* Responses are cached (12 minutes by default). If the API is briefly unavailable or rate-limited, the last good copy is shown instead of an error.

== Installation ==

1. Download `juntavio-events.zip` from the latest GitHub release.
2. In WordPress, go to Plugins > Add New > Upload Plugin and upload the zip, then activate it.
3. Go to Settings > Juntavio Events, paste your Juntavio API key (`jvk_...`) and click "Test connection".
4. Add the "Juntavio Events" block to a page, or use the `[juntavio_events]` shortcode.

== Shortcode ==

`[juntavio_events]` accepts these attributes:

* `limit` (default 6): number of events.
* `categories`: comma-separated category ids.
* `date`: `today`, `tomorrow`, `this_week`, `this_weekend`, `next_week`, `next_weekend`, `this_month` or `custom_date`.
* `customdate`: `YYYY-MM-DD`, used with `date="custom_date"`.
* `free` (default false): only free events.
* `sort` (default `date`): `date` or `newest`.
* `locale`: `en`, `de` or `nl`. Defaults to the site setting.
* `excerpt` (default 0): description excerpt length, 1 to 500 characters.
* `image` (default true): show event images.
* `columns` (default 3): grid columns.
* `detail` (default true): link cards to the event detail page.
* `filters`: comma-separated visitor filters to show: `categories`, `date`, `free`.
* `variant`: `plain` removes the card boxes (borders and background).
* `accent`: hex colour for badges, active chips and buttons, e.g. `#e11d48`.
* `class`: extra CSS classes on the wrapper.
* `listurl`: where the detail page's breadcrumb or back link points.
* `detailstyle`: `page` (default) or `card`.
* `detailheading`: `h2` (default) or `h1` for a dedicated event page.
* `detailback`: `breadcrumb` (default), `link` or `none`.
* `detailsections`: sections to show, in order: `description,facts,location,organizer,actions`.
* `cache`: cache duration in seconds for this element (minimum 60). Defaults to the site setting.
* `detailurl`: open event details on another page that also holds the events element, e.g. `detailurl="/events/"` for a landing page teaser.

Example: `[juntavio_events limit="9" date="this_weekend" filters="categories,date"]`

== Styling and page builders ==

The element is designed to need little or no CSS on a real site:

* It inherits the surrounding font and text colour, and its sizes scale with the font size around it, so it fits light and dark sections alike.
* The grid drops columns when its container gets narrow, so it works inside a narrow page builder column or sidebar.
* The accent colour follows Elementor's global accent colour, or the block theme's `primary` colour, when no accent is set.
* On Elementor sites, event titles use the kit's Primary font and buttons use its Accent font, like Elementor's own Heading and Button widgets.
* Theme heading styles still apply to event titles; only their size is fixed.

In the block editor (also in Kubio and other block-based builders), use the block's Color, Typography and Dimensions settings, the "Cards" and "Plain" styles, and the Accent panel.

In Elementor, Divi and similar builders, place the `[juntavio_events]` shortcode in a Shortcode widget. For finer control, set any of these CSS custom properties on the widget, section or `.jv-events`:

* `--jv-accent`, `--jv-button-bg`, `--jv-button-text`, `--jv-button-radius`
* `--jv-gap`, `--jv-card-min-width`, `--jv-card-padding`, `--jv-card-bg`
* `--jv-border-color`, `--jv-radius`, `--jv-image-ratio` (e.g. `4 / 3`)
* `--jv-title-size`, `--jv-detail-width`, `--jv-detail-title-size`

Example (Elementor Pro, Advanced > Custom CSS): `selector { --jv-radius: 0; --jv-image-ratio: 1; }`

== Frequently Asked Questions ==

= Which map does the detail page use? =

None by default: visitors get an "Open in maps" link (OpenStreetMap, Google Maps, Apple Maps or your own URL). Under Settings > Juntavio Events you can embed OpenStreetMap or your own map HTML. Embedded maps load only after the visitor clicks "Show map", because loading them sends the visitor's IP address to the map provider.

= Can I change the layout of the detail page? =

Yes. Choose the style, heading level and sections in the block or shortcode, restyle it with `--jv-*` CSS tokens, use the `juntavio_events_detail_*` filters, or copy a template from the plugin's `templates/` folder to `yourtheme/juntavio-events/`.

= Where do I get an API key? =

API keys are created in the admin area of your Juntavio city. The key is bound to one city, so the plugin always shows that city's events.

= The detail page shows an error =

The detail page needs a key with the `events:detail` scope. Turn off "Allow detail page" in the block (or use `detail="false"`) if your key only has `events:read`.

= How do I see new events right away? =

Click "Flush cache" under Settings > Juntavio Events. Saving the settings also clears the cache.

== Changelog ==

= 1.0.0 =
* New event detail page: breadcrumb, title, lead, facts table, location, organizer, calendar file and share links. Page or card style, configurable sections, theme template overrides and filters.
* Map settings: links only (default), OpenStreetMap or a custom embed, loaded only after the visitor clicks "Show map".
* Detail pages get the event title in the browser tab, their own canonical URL and schema.org Event data.
* Per-block cache duration (block "Caching" panel, shortcode `cache`).
* "Specific date" option in the block editor.
* Translation template and support for bundled translations, with a German translation included.
* Deleting the plugin now removes its settings and cached data.

= 0.1.0 =
* First release: events block and shortcode, settings page, cached API client, detail view and visitor filters.
