---
name: adapt-juntavio-style
description: Adapt the look of the Juntavio Events plugin (the juntavio/events block and the [juntavio_events] shortcode) to the design of a specific WordPress site or page, using its --jv-* CSS tokens, block style settings and shortcode options instead of forking the plugin CSS. Use this whenever someone wants the events grid, cards, filter bar, buttons or detail view to "match", "fit", "blend in with" or "look like" their theme, page builder (Elementor, Kubio, Divi, Astra, block themes), brand colours or fonts, or says the events look off, too plain, wrong colour, wrong font or out of place on a page, even if they never mention tokens or CSS.
---

# Adapt Juntavio Events to a site's design

The plugin is built to inherit most of a site's look on its own: fonts and
text colour are inherited, borders and surfaces are tinted from
`currentcolor`, the accent follows Elementor's or the block theme's global
colour, and on Elementor sites card titles use the kit's Primary font. So the
job is usually small: measure the page, find the few places where the
element still looks generic, and close the gap with the lightest tool that
does it.

## Order of tools (lightest first)

Prefer the earliest option that achieves the look, because each later one is
more site-specific and easier to break:

1. **Nothing.** Check first. On many themes the defaults already fit.
2. **Per-element settings.** Block: Styles (Cards / Plain), Color, Typography,
   Dimensions, the Accent panel. Shortcode: `variant`, `accent`, `class`,
   `columns`, `image`, `excerpt`. Good for one-off placements.
3. **`--jv-*` tokens in site CSS.** The main tool for a site-wide match
   (radius, card surface, button shape, image ratio, spacing). Tokens are
   custom properties, so they can be set on `.jv-events` or on any ancestor
   (a section, a builder container, `body`) and they inherit.
4. **Targeted overrides on `.jv-events__*` classes.** Only for things no token
   covers (for example an uppercase date line, a different pill shape). Keep
   selectors at `.jv-events .jv-events__x` (two classes) so they beat the
   plugin's rules without `!important`.

Do not edit `assets/events.css` to fit one site: plugin updates overwrite it,
and every other site would inherit the change. The exception is when the user
is deliberately changing the plugin's defaults.

All tokens, classes, block attributes and shortcode options are listed in
`references/tokens.md`. Read it before writing CSS. The event detail page has
its own tokens, section settings, template overrides and hooks (section 7 of
that file); use them when the user wants the detail view to look like their
site's article or event pages.

## Workflow

### 1. Identify the stack

Find the active theme and builder, because that decides where CSS goes and
what the plugin already picks up:

```bash
wp theme list --status=active --fields=name,version
wp plugin list --status=active --fields=name
```

(In this repo's dev setup prefix with `npx wp-env run cli`.) Also note
whether the page uses the block or the shortcode (block markup contains
`<!-- wp:juntavio/events`; Elementor pages hold the shortcode in a Shortcode
widget).

### 2. Measure the page's design

Open a representative page of the site in a browser (ideally one with cards,
buttons and headings, not only the events page) and evaluate
`scripts/inspect-style.js` in it. Either paste the file's contents into a
JavaScript evaluation tool or the devtools console, or, when the plugin
folder is served (as in this repo's wp-env setup), fetch and evaluate it:

```js
const src = await fetch( '/wp-content/plugins/juntavio-wordpress-plugin/.claude/skills/adapt-juntavio-style/scripts/inspect-style.js' ).then( ( r ) => r.text() );
( 0, eval )( src );
```

Run it at desktop width for the design measurements; the card detection also
works on phones. It returns JSON with:

- `stack`: theme stylesheet, Elementor kit, body classes.
- `page`: body text, headings, a body-copy link, a representative button,
  the most common card looks (`cards`, grouped by background, radius, shadow
  and border) and the large section background colours.
- `tokens`: design-system custom properties the page defines (Elementor
  globals, `--wp--preset--*`, Astra, Kadence, Blocksy, Kubio, existing
  `--jv-*`), resolved on `body`.
- `events`: if a `.jv-events` element is on the page, what it currently
  renders (title font, card radius/background/border, accent, button colours,
  their contrast ratio) plus `warnings` for low contrast or overflow.

Any value can be `null` when the page has no such element: `events.button`
only exists where the visitor filter bar or a detail view is shown, so run
the script on a page with `filters` enabled or on `?jv_event=<id>` before
judging buttons. Responsive hiding (for example a header button hidden on
phones) can also hide `page.button` at narrow widths.

Measuring beats guessing: themes often set radius, shadows and button shapes
in ways that are not visible in their settings screens. It also catches
problems that are not the plugin's fault: if the site's own accent fails
contrast with white text, the warning shows up on the plugin's buttons first.
Point that out to the user rather than quietly picking a different colour.

### 3. Map the design to tokens

Compare `page` with `events` and write down only the differences that matter
visually. Typical mapping:

| Site trait (from `page`) | Token or setting |
| --- | --- |
| Card / box corner radius | `--jv-radius` |
| Card background (white boxes on tinted sections) | `--jv-card-bg` |
| Card border colour, or none | `--jv-border-color` (`transparent` for none) |
| Card shadow | override `.jv-events .jv-events__card { box-shadow: … }` |
| Button background / text | `--jv-button-bg`, `--jv-button-text` |
| Button shape (pill, square) | `--jv-button-radius` |
| Brand / accent colour | `--jv-accent` (or block Accent panel / shortcode `accent`) |
| Heading font (if titles do not already match) | `--jv-title-font`, `--jv-title-weight` |
| Heading size scale | `--jv-title-size`, `--jv-detail-title-size` |
| Image crop (square, 4:3, 3:2) | `--jv-image-ratio` |
| Spacing rhythm | `--jv-gap`, `--jv-card-padding` |
| Boxes already provided by the layout | Plain style (`is-style-plain`, shortcode `variant="plain"`) |
| Detail page title decoration (underline, wave) | `--jv-detail-mark: block` plus `--jv-detail-mark-*` (mask for shapes); off by default |
| Info tables / definition lists on the site | `--jv-facts-bg`, `--jv-facts-divider`, `--jv-facts-label-width` |
| Detail page structure differs (order, extra rows) | `detailsections`, the `juntavio_events_detail_facts` filter, or a template override |

Use the site's own values rather than inventing new ones. When the site
exposes a variable (for example `--e-global-color-accent` or
`--wp--preset--color--contrast`), reference it (`--jv-button-bg:
var(--wp--preset--color--contrast)`) so later palette changes carry over.

Keep contrast in mind when changing button or accent colours: `events.buttonContrast`
should stay at 4.5 or above. Pills and chips use tinted backgrounds with
inherited text colour, so the accent itself rarely causes contrast problems.

### 4. Put the CSS where this site keeps CSS

| Stack | Where site-wide CSS goes |
| --- | --- |
| Classic theme (Astra, Hello Biz, Kadence, GeneratePress, …) | Appearance > Customize > Additional CSS (`wp_update_custom_css_post()` from WP-CLI) |
| Block theme (Twenty Twenty-Four/Five, …) | Site Editor > Styles > Additional CSS, or `styles.css` in a child theme's `theme.json` |
| Elementor Pro | Site Settings > Custom CSS (kit), or the section's Advanced > Custom CSS with `selector { --jv-…: …; }` |
| Elementor Free | Additional CSS (classic themes) or a child theme stylesheet; Free has no per-widget CSS |
| Kubio / other block builders | The block's own settings first; site-wide tokens in Additional CSS |
| Child theme exists | Its `style.css` |

Wrap the tokens in a short comment saying they are for Juntavio Events, so
the next person knows why they are there. If existing Additional CSS is
present, append to it rather than replacing it (read it first:
`wp eval 'echo wp_get_custom_css();'`).

For a single placement, prefer the element's own settings or a `class`
shortcode attribute plus a scoped rule over site-wide tokens.

### 5. Verify

Reload the page and run `scripts/inspect-style.js` again. Then check, ideally
with screenshots:

- the listing, the visitor filter bar (if enabled) and a detail view
  (`?jv_event=<id>` from any card link),
- a dark section if the site has one (colours should still read),
- a narrow column or a phone-width viewport (the grid drops columns on its
  own; nothing should overflow horizontally),
- `events.warnings` is empty.

Plugin responses are cached, but CSS changes need no cache flush. A page
cache or Elementor's CSS cache might: in Elementor use Tools > Regenerate
CSS, or `wp elementor flush-css`.

### 6. Report

Tell the user what you changed and where it lives (for example "4 tokens in
Additional CSS"), which differences you left alone and why, and show before
and after screenshots when you have them.

## Example

Site: Astra with Elementor Free, white cards with 12px radius and a soft
shadow on a light grey section, pill buttons in the brand blue `#1E5BD8`,
headings in "Manrope" 700.

The inspector shows the events already use the Elementor accent (blue) and
Manrope titles, but cards have 8px corners and a border, and buttons are
square-ish. Result, appended to Additional CSS:

```css
/* Juntavio Events: match the site's cards and pill buttons. */
.jv-events {
	--jv-radius: 12px;
	--jv-card-bg: #fff;
	--jv-border-color: transparent;
	--jv-button-radius: 999px;
}

.jv-events .jv-events__card {
	box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08);
}
```

No accent or font tokens were needed because the plugin already followed the
Elementor kit.
