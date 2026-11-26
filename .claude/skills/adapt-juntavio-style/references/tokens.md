# Juntavio Events styling reference

Source of truth: `assets/events.css`, `includes/class-jv-events-render.php`,
`src/events/block.json` and the shortcode in `juntavio-events.php`. If this
file and the code disagree, the code wins; update this file.

## Contents

1. CSS tokens
2. What the plugin picks up automatically
3. Block settings and attributes
4. Shortcode options
5. Markup and classes (for targeted overrides)
6. Specificity rules
7. Detail page: tokens, sections, templates, hooks, map

## 1. CSS tokens

All optional. Set them on `.jv-events` or any ancestor. Defaults shown are
what applies when the token is unset.

| Token | Affects | Default |
| --- | --- | --- |
| `--jv-accent` | Free badge tint, active chip, focus rings, and the button background unless `--jv-button-bg` is set | Elementor `--e-global-color-accent`, then `--wp--preset--color--primary`, then text colour |
| `--jv-button-bg` | Filter button, "Visit event page" button | `--jv-accent` chain, then `--wp--preset--color--contrast`, then `#1e1e1e` |
| `--jv-button-text` | Button label colour | `--wp--preset--color--base`, then `#fff` |
| `--jv-button-radius` | Button corners | `0.4em` |
| `--jv-radius` | Card, filter bar, detail view and notice corners; image corners in Plain style | `0.5em` |
| `--jv-card-bg` | Card and detail background | 3% tint of the text colour |
| `--jv-border-color` | Card, detail and filter bar border | 14% tint of the text colour |
| `--jv-card-padding` | Card body padding (detail uses 1.5x) | `1em` |
| `--jv-gap` | Space between cards; space under the filter bar | `1.5em` |
| `--jv-card-min-width` | Narrowest a card gets before the grid drops a column | `15em` |
| `--jv-image-ratio` | Card image aspect ratio, e.g. `1`, `4 / 3`, `3 / 2` | `16 / 9` |
| `--jv-title-size` | Card title size | `1.125em` |
| `--jv-detail-title-size` | Detail view title size | `clamp(1.75em, 1.2em + 2.4vw, 2.75em)` |
| `--jv-detail-width` | Max width of the detail view | `56rem` |
| `--jv-detail-lead-size` | Lead paragraph size | `1.2em` |
| `--jv-detail-mark` | Shows an accent mark under the detail title when set to `block` | `none` (off) |
| `--jv-detail-mark-color` | Mark colour | `--jv-accent` chain |
| `--jv-detail-mark-width` / `-height` | Mark size | `3.5em` / `0.3em` |
| `--jv-detail-mark-mask` | Mark shape as a CSS mask image (e.g. an SVG wave) | `none` (rounded bar) |
| `--jv-section-title-size` | "Location" / "Organizer" headings | `1.5em` |
| `--jv-facts-bg` | Facts row background | 5% tint of the text colour |
| `--jv-facts-divider` | Line under each facts row | 55% of the text colour |
| `--jv-facts-label-width` | Label column width (rows stack below ~34em) | `14em` |
| `--jv-map-height` | Max height of the embedded map | `24rem` |
| `--jv-control-height` | Height of the filter bar's date select, "Free only" toggle and Filter button (the theme keeps the select's border and arrow) | `2.5em` |
| `--jv-title-font` | Title font family (Elementor sites only) | Elementor Primary font |
| `--jv-title-weight` | Title weight (Elementor sites only) | Elementor Primary weight, then `600` |
| `--jv-button-font` | Button, chip and pill font (Elementor sites only) | Elementor Accent font |
| `--jv-columns` | Max columns | Set inline per element from the block/shortcode `columns` option; change it there, not in CSS |

Sizes are in `em`, so the whole element scales with its font size (the
block's Typography > Font size, or the font size of the surrounding
section).

On non-Elementor sites, titles keep the theme's own `h3`/`h2` font, weight
and colour; to force a font there, use a targeted override:
`.jv-events .jv-events__title { font-family: …; }`.

## 2. What the plugin picks up automatically

- Font family, text colour and font size from the surrounding element.
- Light and dark sections: all tints come from `currentcolor`.
- Accent colour from Elementor's kit or the block theme's `primary` preset.
- On Elementor (body has an `elementor-kit-*` class): titles use the kit's
  Primary font, buttons and pills its Accent font.
- Theme heading styles on titles (only size and margins are pinned).
- Theme input styles on the date dropdown.
- Container width: the grid drops columns in narrow columns or sidebars.

Not picked up: theme button styles (buttons are pinned so link colours cannot
make them unreadable), theme card shadows and radius.

## 3. Block settings and attributes

In the editor (also Kubio and other block-based builders):

- Styles: "Cards" (default) or "Plain" (no card box). Saved as
  `"className":"is-style-plain"`.
- Color: Text, Background (on the wrapper). Saved as `textColor`,
  `backgroundColor` or `style.color.*`.
- Typography: Font size, Line height, Font family.
- Dimensions: Padding, Margin.
- Accent panel: `"accentColor":"#rrggbb"` (sets `--jv-accent` inline).
- Display: `columns` (1-6), `showImage`, `excerptLength`, `enableDetail`.

Example block markup with styling:

```html
<!-- wp:juntavio/events {"columns":2,"accentColor":"#e11d48","className":"is-style-plain","style":{"spacing":{"padding":{"top":"2rem","bottom":"2rem"}}}} /-->
```

## 4. Shortcode options

Styling-related `[juntavio_events]` attributes:

| Attribute | Effect |
| --- | --- |
| `variant="plain"` | Plain style (no card box) |
| `accent="#rrggbb"` | Sets `--jv-accent` on this element (hex only) |
| `class="a b"` | Extra wrapper classes, for scoped CSS |
| `columns="3"` | Max columns |
| `image="false"` | Hide images |
| `excerpt="120"` | Description excerpt length (0 = off) |
| `filters="categories,date,free"` | Visitor filter bar |
| `detail="false"` | Cards are not links |
| `detailurl="/events/"` | Card links open the detail view on another page |

## 5. Markup and classes

```
.jv-events                         wrapper (block: plus block-support classes)
  form.jv-events__filters          visitor filter bar (optional)
    fieldset.jv-events__filter-group > legend + .jv-events__chips > label.jv-events__chip
    .jv-events__filter > label + select
    label.jv-events__chip.jv-events__chip--standalone   ("Free only")
    .jv-events__filter-actions > button.jv-events__filter-submit.jv-events__button + a.jv-events__filter-reset
  .jv-events__grid
    a.jv-events__card.jv-events__card--link   (or article.jv-events__card when detail is off)
      .jv-events__media > img
      .jv-events__body
        span.jv-events__category
        p.jv-events__date
        h3.jv-events__title
        p.jv-events__meta > span.jv-events__location + span.jv-events__badge ("Free")
        p.jv-events__excerpt
  p.jv-events__empty               no matching events
  p.jv-events__notice              admin-only error / setup notice

Detail view (?jv_event=<id>), one template per part (see section 7):
  article.jv-events__detail.jv-events__detail--page|--card
    nav.jv-events__breadcrumb > ol > li > a   (or p.jv-events__back > a)
    header.jv-events__header > h1|h2.jv-events__title + span.jv-events__mark (hidden by default)
    section.jv-events__section--description
      p.jv-events__lead
      .jv-events__content(.has-media) > figure.jv-events__detail-media > img
                                      + .jv-events__description
    section.jv-events__section--facts > dl.jv-events__facts
      > .jv-events__fact.jv-events__fact--date|category|admission > dt + dd
    section.jv-events__section--location > h2|h3.jv-events__section-title
      .jv-events__map[data-jv-map] > template + .jv-events__map-consent
      dl.jv-events__facts (venue, directions > a.jv-events__map-link)
    section.jv-events__section--organizer > dl.jv-events__facts (name, website, social)
    section.jv-events__section--actions
      .jv-events__actions > a.jv-events__button (website), a.jv-events__button--secondary
        (calendar), button[data-jv-share]
      p.jv-events__share > a.jv-events__share-link…, button.jv-events__copy
```

## 6. Specificity rules

- Plugin layout and pinned rules use two classes, e.g.
  `.jv-events .jv-events__card` (0,2,0). Match that level to override; add
  an element or a third class only if a builder's own rules still win.
- The date dropdown's cosmetics are inside `:where()` (zero specificity), so
  any theme input rule already wins.
- Card links reset colour and underline at `.jv-events a.jv-events__card`
  (0,2,1), which beats Elementor kit link rules (`.elementor-kit-N a`).
- Avoid `!important`; if it seems necessary, a token is usually the better
  route.

## 7. Detail page

Settings per element (block "Detail page" panel / shortcode):

| Block | Shortcode | Values |
| --- | --- | --- |
| Style | `detailstyle` | `page` (default, no box) or `card` |
| Title heading | `detailheading` | `h2` (default, below a page title) or `h1` (page of its own) |
| Back navigation | `detailback` | `breadcrumb` (default), `link`, `none` |
| Sections | `detailsections` | Comma list, in order: `description,facts,location,organizer,actions` |
| Open details on another page | `detailurl` | URL of a page that also holds an events element |
| Back link target | `listurl` | URL the breadcrumb/back link points to |

Site settings (Settings > Juntavio Events > Event detail page): map mode
(links only, OpenStreetMap embed, custom embed template), click-to-load
consent, provider name, and the "Open in maps" link provider (OpenStreetMap,
Google, Apple, custom URL). Placeholders: `{lat}`, `{lng}`, `{name}`,
`{address}`, `{query}`, `{query_url}`.

Template overrides: copy any file from the plugin's `templates/` to
`yourtheme/juntavio-events/` with the same path (`detail.php`,
`detail/back.php`, `detail/header.php`, `detail/description.php`,
`detail/facts.php`, `detail/location.php`, `detail/organizer.php`,
`detail/actions.php`). Templates receive `$jv` (view model) and `$jv_args`.

Hooks:

| Hook | Use |
| --- | --- |
| `juntavio_events_detail_sections` (filter) | Add, remove or reorder sections; a new name loads `detail/<name>.php` |
| `juntavio_events_detail_facts` (filter) | Add rows: `array( 'key', 'label', 'value_html' )` |
| `juntavio_events_detail_view` (filter) | Change the view model |
| `juntavio_events_map_html` (filter) | Return your own map markup (Leaflet, Google, …) |
| `juntavio_events_map_link` (filter) | Change the "Open in maps" URL |
| `juntavio_events_share_links` (filter) | Change the share links |
| `juntavio_events_json_ld` (filter) | Change or disable (`array()`) the schema.org Event data |
| `juntavio_events_template` (filter) | Point a template name to another file |
| `juntavio_events_before_detail_section` / `_after_detail_section` (actions) | Output around a section |

Example: an Emmerich-style wave under the title (off by default) and tinted rows.

```css
.jv-events {
	--jv-detail-mark: block;
	--jv-detail-mark-width: 4.5em;
	--jv-detail-mark-height: 0.75em;
	--jv-detail-mark-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 60 12'%3E%3Cpath d='M3 6c4-5 8-5 12 0s8 5 12 0 8-5 12 0 8 5 12 0' fill='none' stroke='%23000' stroke-width='4' stroke-linecap='round'/%3E%3C/svg%3E");
	--jv-facts-bg: #eef3f2;
	--jv-facts-divider: #12343b;
}
```
