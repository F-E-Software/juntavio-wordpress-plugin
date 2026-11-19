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
| `--jv-detail-title-size` | Detail view title size | `1.6em` |
| `--jv-detail-width` | Max width of the detail view | `48rem` |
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

Detail view (?jv_event=<id>):
  p.jv-events__back > a
  article.jv-events__detail
    .jv-events__detail-media > img
    .jv-events__detail-body
      p.jv-events__meta (category + badge), p.jv-events__date, h2.jv-events__title,
      p.jv-events__location (+ a.jv-events__map), .jv-events__description,
      p.jv-events__cta > a.jv-events__external.jv-events__button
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
