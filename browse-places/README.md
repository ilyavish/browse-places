# Browse Places

Small WordPress plugin for a compact, crawlable, mobile-friendly country/place sidebar.

## Install

Upload the `browse-places` folder to:

```text
wp-content/plugins/browse-places
```

Then activate **Browse Places** in WordPress admin.

## Shortcode

Use this in a sidebar shortcode block, widget, template, or page:

```text
[browse_places taxonomy="category" title="Browse Places" featured="united-states,italy,france,japan,spain,greece,mexico,united-kingdom,canada,portugal" hide_roots="africa,asia,australia,caribbean,central-america,europe,middle-east,north-america,oceania,south-america,south-pacific,travel"]
```

## What It Does

- Renders real HTML links server-side, so search engines can crawl the place URLs.
- Keeps the sidebar compact with quick country links and a collapsed full browser.
- Adds lightweight JavaScript search inside the full browser without hiding the links from SEO.
- Lets you hide broad top-level terms like `Europe` or `North America`.
- Promotes their children, such as `United States`, into the visible list.
- Shows featured countries first.
- Uses large tap targets and responsive spacing for mobile.

## Attributes

| Attribute | Default | Notes |
| --- | --- | --- |
| `taxonomy` | `category` | Use your place taxonomy slug if different. |
| `title` | `Browse Places` | Widget heading. |
| `featured` | empty | Comma-separated term slugs or names to pin at the top. USA aliases such as `usa`, `us`, and `united-states` resolve to the same matching term. |
| `hide_roots` | empty | Comma-separated root term slugs to hide and replace with their children. |
| `max_depth` | `2` | Number of hierarchy levels to display. |
| `quick_count` | `8` | Number of quick links to show when `featured` is empty. |
| `browse_label` | `Browse all places` | Label for the collapsed full browser. |
| `hide_empty` | `true` | Set `false` to show empty terms. |
| `show_search` | `true` | Set `false` to remove search. |
| `show_counts` | `true` | Set `false` to hide counts. |

## Sidebar Widget

The plugin also registers a classic WordPress widget named **Browse Places**. If your theme uses block widgets, add a Shortcode block and paste the shortcode above.
