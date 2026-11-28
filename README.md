# Juntavio Events for WordPress

[![Build plugin](https://github.com/F-E-Software/juntavio-wordpress-plugin/actions/workflows/release.yml/badge.svg)](https://github.com/F-E-Software/juntavio-wordpress-plugin/actions/workflows/release.yml)
![WordPress 6.8+](https://img.shields.io/badge/WordPress-6.8%2B-21759b)
![PHP 8.0+](https://img.shields.io/badge/PHP-8.0%2B-777bb4)
![License GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

Show the upcoming events of your [Juntavio](https://juntavio.com) city on any
WordPress page, as a block or with the `[juntavio_events]` shortcode.

- Responsive event grid with dates, locations, category pills and a "Free" badge
- Optional detail page per event, and optional visitor filters (category, date, free only)
- Blends into your theme: inherits fonts and colours, works in Elementor, Kubio and block themes
- All API requests run on your server; the API key never reaches the browser
- Responses are cached (12 minutes by default), with the last good copy shown if the API is briefly down

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Setup](#setup)
- [Usage](#usage)
- [Styling](#styling)
- [Event detail page](#event-detail-page)
- [Development](#development)
- [License](#license)

## Requirements

- WordPress 6.8 or newer
- PHP 8.0 or newer
- A Juntavio API key (`jvk_...`) for your city, created in the city's Juntavio
  admin area. The `events:read` scope is enough for the listing; the event
  detail page also needs `events:detail`.

## Installation

### 1. Get the plugin zip

Download `juntavio-events.zip` from the
[latest release](https://github.com/F-E-Software/juntavio-wordpress-plugin/releases/latest).

Need changes that are not released yet? Every build on `main` also produces
the zip:

1. Open the [latest successful run](https://github.com/F-E-Software/juntavio-wordpress-plugin/actions/workflows/release.yml?query=branch%3Amain+is%3Asuccess) of the "Build plugin" workflow.
2. Under **Artifacts**, download `juntavio-events`.
3. Unzip that download once. Inside is `juntavio-events.zip`, the file to
   upload to WordPress. (GitHub always wraps artifacts in an extra zip.)

### 2. Install it in WordPress

1. In your WordPress admin, go to **Plugins > Add New Plugin > Upload Plugin**.
2. Choose `juntavio-events.zip` and click **Install Now**.
3. Click **Activate**.

To update later, upload the newer zip the same way and confirm
**Replace current with uploaded**. Your settings are kept. Deleting the plugin
(not just deactivating it) removes its settings, API key and cached data.

<details>
<summary>Install with WP-CLI instead</summary>

```bash
wp plugin install juntavio-events.zip --activate
```

</details>

## Setup

1. Go to **Settings > Juntavio Events**.
2. Paste your API key and click **Save Changes**. The key is stored on the
   server and never shown again in full.
3. Click **Test connection**. You should see "Connection OK" and the number of
   events available for your key.

Optional settings on the same screen:

| Setting | Default | Notes |
| --- | --- | --- |
| Cache duration | 720 s (12 min) | Minimum 60 s. **Flush cache** shows new events right away. |
| Default locale | English | Also available: Deutsch, Nederlands |
| Default number of events | 20 | Used when a block or shortcode does not set one |

## Usage

### Block editor

Add the **Juntavio Events** block to any page or post. In the block sidebar you can:

- choose the number of events, date range, sort order, categories, locale and
  "free only",
- set columns, images, excerpt length and whether cards link to a detail page,
- turn on visitor filters (categories, date, free only),
- pick the **Cards** or **Plain** style, colours, typography, spacing and an accent colour.

The editor preview shows the real, cached events.

### Shortcode (Elementor, Divi, classic editor, widgets)

```text
[juntavio_events limit="9" date="this_weekend" filters="categories,date"]
```

In Elementor, put it in a **Shortcode** widget.

| Attribute | Default | Description |
| --- | --- | --- |
| `limit` | `6` | Number of events (max 100) |
| `categories` | | Comma-separated category ids |
| `date` | | `today`, `tomorrow`, `this_week`, `this_weekend`, `next_week`, `next_weekend`, `this_month`, `custom_date` |
| `customdate` | | `YYYY-MM-DD`, with `date="custom_date"` |
| `free` | `false` | Only free events |
| `sort` | `date` | `date` (soonest first) or `newest` |
| `locale` | site setting | `en`, `de` or `nl` |
| `columns` | `3` | Maximum columns; fewer on narrow screens |
| `image` | `true` | Show event images |
| `excerpt` | `0` | Description excerpt length, 1 to 500 characters |
| `detail` | `true` | Link cards to the event detail view |
| `cache` | site setting | Cache duration in seconds for this element (minimum 60) |
| `detailurl` | current page | Open details on another page, e.g. `/events/` for a teaser on the home page |
| `filters` | | Visitor filters to show: `categories`, `date`, `free` |
| `listurl` | current page | Where the detail page's breadcrumb or back link points |
| `detailstyle` | `page` | `page` (no box) or `card` |
| `detailheading` | `h2` | `h1` when the detail view is the page's main content |
| `detailback` | `breadcrumb` | `breadcrumb`, `link` or `none` |
| `detailsections` | all | Comma-separated, in order: `description,facts,location,organizer,actions` |
| `variant` | | `plain` removes the card boxes |
| `accent` | theme accent | Hex colour for badges, chips and buttons, e.g. `#e11d48` |
| `class` | | Extra CSS classes on the wrapper |

## Styling

Out of the box the events inherit your theme's fonts and text colour, work on
light and dark sections, and pick up the accent colour from Elementor's global
colours or your block theme's palette. On Elementor sites, titles also use the
kit's heading font.

For a closer match, set CSS custom properties in **Appearance > Customize >
Additional CSS** (or your theme's or builder's custom CSS):

```css
.jv-events {
	--jv-radius: 16px;          /* card corners */
	--jv-card-bg: #fff;         /* card background */
	--jv-button-radius: 999px;  /* pill buttons */
	--jv-image-ratio: 4 / 3;    /* image crop */
}
```

All tokens, classes and options are listed in
[`.claude/skills/adapt-juntavio-style/references/tokens.md`](.claude/skills/adapt-juntavio-style/references/tokens.md).
That folder is also a Claude Code skill: an AI agent working in this repo can
measure a site and adapt the styling for you.

## Event detail page

Clicking an event opens its detail view: breadcrumb, title, lead paragraph, image beside the description, a facts table (date,
category, admission), location, organizer, and buttons for the event website,
**Add to calendar** (an `.ics` file) and sharing (plain links, no tracking
scripts). The browser tab shows the event title, the canonical URL keeps the
event id, and schema.org Event data is added for search engines.

**Dedicated detail page (recommended).** Create a page (e.g. `/event/`) with
an events block or `[juntavio_events detailheading="h1" listurl="/events/"]`,
and point your listings to it with `detailurl="/event/"` (block: Detail page >
"Open details on another page"). The event title then is the page's main
heading, without the listing page's hero above it.

**Customizing, from light to deep:**

1. Block "Detail page" panel or shortcode options: style, heading level, back
   navigation and which sections show.
2. CSS tokens such as `--jv-facts-bg`, `--jv-facts-divider` and
   `--jv-detail-width`, plus an optional accent mark under the title
   (`--jv-detail-mark: block`, off by default).
3. Filters: `juntavio_events_detail_sections`, `juntavio_events_detail_facts`,
   `juntavio_events_detail_view`, `juntavio_events_share_links`,
   `juntavio_events_json_ld`.
4. Template overrides: copy a file from `templates/` (e.g.
   `templates/detail/facts.php`) to `yourtheme/juntavio-events/` with the same
   path.

The full list is in the
[token reference](.claude/skills/adapt-juntavio-style/references/tokens.md#7-detail-page).

### Maps

The plugin does not pick a map provider. Under **Settings > Juntavio Events >
Event detail page**:

| Map setting | What visitors get |
| --- | --- |
| Links only (default) | An "Open in maps" link; nothing is loaded from third parties |
| OpenStreetMap embed | OpenStreetMap's embed in an iframe |
| Custom embed | Your HTML with `{lat}`, `{lng}`, `{name}`, `{address}`, `{query}`, `{query_url}` placeholders (own tile server, Google Maps with your key, …) |

Embedded maps are click-to-load by default: a placeholder explains that data
goes to the provider and the map loads only after **Show map**. Turn that off
if a consent plugin already blocks the map. The "Open in maps" link can point
to OpenStreetMap, Google Maps, Apple Maps or a custom URL. For full control,
return your own markup from the `juntavio_events_map_html` filter.

The organizer section shows what the Juntavio API provides: name, website and
social profiles (no phone, email or address).

## Development

You need Node.js, Composer and Docker (for the local WordPress).

```bash
npm install
composer install
npm run env:start   # WordPress at http://localhost:8888 (admin / password)
npm start           # rebuild the block on changes
```

| Command | What it does |
| --- | --- |
| `npm run build` | Production build of the block into `build/` |
| `npm run lint:js` / `npm run lint:css` | Lint JavaScript and CSS |
| `composer lint:php` / `composer lint:php:fix` | PHPCS (WordPress Coding Standards) and auto-fix |
| `npm run plugin-zip` | Create `juntavio-events.zip` (run `npm run build` first) |
| `npm run demo:seed` | Build a demo city website with Elementor on the dev site |
| `npm run docs:setup` | Prepare the tests site (port 8889) for the Juntavio docs screenshots |
| `npm run docs:demo:start` / `docs:demo:setup` | Start and prepare the docs demo site (port 8890) |
| `npm run i18n:pot` | Regenerate `languages/juntavio-events.pot` |
| `npm run i18n:json` | Build the block editor's JSON translation files from `.po` files |
| `npm run env:stop` | Stop the local WordPress |

The dev site talks to a Juntavio running on your machine at
`http://localhost:3000` (set in `.wp-env.json` via `JV_EVENTS_API_BASE_URL`).
Add an API key from that instance under **Settings > Juntavio Events**.

### Documentation screenshots

The user documentation (in the Juntavio monorepo, `apps/docs`) shows
screenshots of this plugin in English and German. They are taken by the
monorepo's `pnpm docs:screenshots` on the wp-env **tests** site
(`http://localhost:8889`), so the dev site is left alone:

1. In the monorepo: `pnpm db:demo-data:docs` (the docs city "Anytown" with
   events and a fixed local API key) and `pnpm dev:web`.
2. Here: `npm run env:start`, then `npm run docs:setup` (`demo/docs-site.php`:
   Twenty Twenty-Five, German language pack, the plugin connected to Anytown,
   an "Events" page with the block). Re-running it resets the site.
3. In the monorepo: `pnpm docs:screenshots wordpress/settings` (one shot) or
   without a name for all of them.

The "Example website" and "Custom maps" shots come from a third, separate
WordPress at `http://localhost:8890` (`.wp-env.docs-demo.json`, its own
containers): `npm run docs:demo:start`, then `npm run docs:demo:setup`
(`demo/docs-demo-site.php`: Hello Biz, Elementor, the city template in English
and German, the OpenStreetMap embed). `npm run docs:demo:stop` stops it.

### Translations

German (`de_DE`) is included.

1. Run `npm run i18n:pot` after changing any user-facing string.
2. Create `languages/juntavio-events-<locale>.po` from the `.pot` (for example
   with Poedit) and translate it.
3. Compile it: `npx wp-env run cli wp i18n make-mo wp-content/plugins/juntavio-wordpress-plugin/languages`,
   then run `npm run i18n:json` for the block editor strings.

The `.po`, `.mo` and `.json` files in `languages/` ship in the zip.
Translations installed in `wp-content/languages` take precedence.

### Releases

The [Build plugin](.github/workflows/release.yml) workflow lints, builds and
zips the plugin on every push and pull request. To publish a release:

1. Bump the version in `juntavio-events.php` (header and `JV_EVENTS_VERSION`),
   `readme.txt` (`Stable tag`), `package.json` and `src/events/block.json`,
   and add the changes to the changelog in `readme.txt`.
2. Commit, then push a tag: `git tag v1.1.0 && git push origin v1.1.0`.
3. The workflow checks that all versions match the tag and creates a GitHub
   release with `juntavio-events.zip` attached.

`readme.txt` is the WordPress.org-format readme. This `README.md` is for
GitHub. The zip tool adds it (and `package.json`) to the plugin zip
automatically; WordPress ignores both.

## License

GPL-2.0-or-later. See [the license text](https://www.gnu.org/licenses/gpl-2.0.html).
