# Juntavio Events — Plugin Plan

A WordPress plugin that displays events from the **Juntavio** city API as a CMS
element (Gutenberg block + shortcode), caching API requests with a configurable
duration (default **12 minutes**, since the API itself caches ~10 minutes).

## Decisions

- **Rendering surface:** dynamic (server-rendered) Gutenberg block **and** a
  `[juntavio_events]` shortcode, sharing one PHP renderer.
- **Data wiring:** built against the documented API shape; the real key and base
  URL are entered later in the settings page. A "Test connection" action
  validates the key once available.
- **All API calls are server-side** — the key never reaches the browser.

## API contract (source: `D:\lm`, `apps/web`)

- Base URL: prod `https://juntavio.com/api/public/v1`; local dev
  `http://localhost:3000/api/public/v1`.
  - From inside the wp-env Docker container, reach a Juntavio running on the host
    via `http://host.docker.internal:3000/api/public/v1` (not `localhost`).
- Auth: `Authorization: Bearer jvk_<prefix12>_<secret43>` (CityApiKey). The key
  is bound to one city server-side; never pass a city id.
- `GET /events` (scope `events:read`): params `page`, `limit` (max 100),
  `search`, `categories` (csv ids), `isFree=true`, `date`
  (`today|tomorrow|this_week|this_weekend|next_week|next_weekend|this_month|custom_date`),
  `customDate=YYYY-MM-DD`, `locale`, `sort` (`date|newest`), `excerpt`
  (`true` = 200 chars, or `1`-`500` → adds `descriptionText`).
  Response: `{ data: [...], pagination: { page, limit, total, pages } }`.
  Event fields: `id, title, originalTitle, isMachineTranslated, startDateTime,
  endDateTime` (nullable), `location, address, isFree, image, categoryId,
  cityId, userId`. Only approved, upcoming events.
- `GET /events/{id}` (scope `events:detail`): adds `description` (Tiptap JSON),
  `descriptionHtml` (pre-sanitized), `descriptionText`, `lat`, `lng`,
  `externalLink`. Past events remain reachable by id.
- Also available: `/categories`, `/city`, `/organizers`, `/organizers/{id}`.
- Responses are `Cache-Control: no-store`; rate-limited per key per hour with
  `X-RateLimit-Limit/Remaining/Reset` and `Retry-After` on 429. Errors:
  `{ error, message }` with codes `unauthorized | invalid_key | key_expired |
  key_revoked | api_disabled | insufficient_scope | invalid_request | not_found
  | rate_limited | internal_error`.
- Full API docs live in the monorepo at `apps/web/docs/api/*/en.mdx`.

## Architecture

```
my-plugin/
├── my-plugin.php                       # bootstrap, constants, requires, hooks
├── includes/
│   ├── class-jv-events-client.php      # HTTP: wp_remote_get + Bearer, error normalization
│   ├── class-jv-events-cache.php       # transients: key hashing, TTL, stale fallback
│   ├── class-jv-events-settings.php    # admin settings page + Settings API
│   └── class-jv-events-render.php      # shared HTML renderer (Phase 2)
├── src/events-block/                   # dynamic Gutenberg block (Phase 2)
│   ├── block.json                      # attributes + "render": "file:./render.php"
│   ├── edit.js                         # InspectorControls + <ServerSideRender>
│   └── render.php                      # server render → cache → client → renderer
└── (build/, composer, phpcs, wp-env)
```

### Caching design (core requirement)

- WordPress **transients**, keyed by `md5(base_url + normalized params + locale +
  cache_version + kind)`.
- Configurable TTL, **default 720s (12 min)**, minimum 60; per-block override.
- **Stale-while-error:** a long-lived (24h) backup copy is served when a live
  fetch fails or is rate-limited, so brief outages / rate spikes degrade to
  slightly stale data instead of an error.
- **Invalidation:** a `cache_version` integer folded into every key; the Flush
  button and any settings save bump it, orphaning all entries at once.

### Security & rendering

- Escape all output (`esc_html`, `esc_url`, `esc_attr`); dates via `wp_date()`.
- Run `descriptionHtml` through `wp_kses` with the documented tag allowlist.
- API key stored server-side; write-only in the UI (blank submit keeps the
  saved key, so the secret is never echoed back into the form).
- Enqueue block/shortcode CSS only when the element is present on the page.

## Phases

1. **Core — client + cache + settings.** ✅ Done.
   - Files: `includes/class-jv-events-{client,cache,settings}.php`, bootstrap in
     `my-plugin.php`. Option `juntavio_events_settings`, cache-version option
     `juntavio_events_cache_version`. Settings page with base URL, key, cache
     duration, locale, default limit, plus Test connection + Flush cache.
   - Verified: PHPCS clean, loads in wp-env, client error-path returns clean
     `WP_Error`.
2. **CMS element — dynamic block + shortcode** using the shared renderer.
3. **Polish** — category selector, empty/error states, i18n, PHPCS pass.
4. **Optional** — single-event detail view (`/events/{id}`).

## Testing

Integration testing needs a valid `jvk_` key. Options: point the plugin at a
local Juntavio (`http://host.docker.internal:3000/api/public/v1`) with a key
generated from its admin (needs a public city + demo data), or use a real
`juntavio.com` key. Unit-level work can run against a stubbed response.

## Local dev environment

- Node (nvm) / Composer / PHP native in Ubuntu (WSL); plugin lives at
  `~/projects/my-plugin`.
- `npm start` — JS/CSS watch build.
- `npm run env:start` / `env:stop` — wp-env local WordPress at
  `http://localhost:8888` (admin / password).
- `composer lint:php` / `composer lint:php:fix` — PHPCS / PHPCBF.
