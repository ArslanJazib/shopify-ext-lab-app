# Storefront notes

## Theme editor settings or admin settings?

Use theme editor settings for how something looks or where it sits, because that depends on the theme. Use admin settings for anything that should be the same whichever theme is live.

| | Theme editor settings | Admin settings |
|---|---|---|
| Saved per | Theme | Shop |
| Set in | The theme editor | The app's Storefront page |
| Stored in | The theme's files | An app-data metafield on the app installation |
| Read in Liquid with | `block.settings` | `app.metafields.storefront.settings` |
| Use for | Colour, position, labels tied to a design, the product or size guide a block shows | Business choices and text shared by every theme |
| When the merchant changes theme | They set it again | It stays |
| Example here | The help button's colour and position | The quote button's text, and whether the quote page shows prices |

The blocks read both in Liquid, so showing them never calls the app's server. The quote page is different: it comes from the app through the App Proxy, which reads the admin settings from its cache.

## Why not ScriptTags or theme file edits?

- **Theme file edits** stay behind after an uninstall. The app loses its API access when it's removed, so it can't clean up, and the merchant is left with dead code or errors.
- **ScriptTags** load on every page whether it needs them or not, and the merchant can't place or turn them off in the theme editor. Any markup the app added for them to use also stays behind.
- **Theme app extensions** never change the theme's code. Shopify hosts the files and stops showing the blocks when the app is uninstalled.

## Themes tested

Not tested in a real theme yet.

| Theme | Help button | Swatches | Size guide | Quote form |
|---|---|---|---|---|
| | | | | |
| | | | | |

## Legacy audit

Not started. Search each repository for ScriptTag use, theme file edits through the assets API, and injected `<script>` tags.

| App | What it injects | How | Where in the code | Move to (app embed or app block) |
|---|---|---|---|---|
| | | | | |
