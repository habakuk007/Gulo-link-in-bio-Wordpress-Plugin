# Readme translations (translate.wordpress.org)

Translations of the `readme.txt` (plugin directory page). They are **not** part of the plugin: WordPress never loads a readme translation from a file, and this folder is excluded from the release (listed in `.distignore`). It is a subfolder of `languages/`; `composer make:mo` does not descend into it, so these files are not compiled.

| File | Locale | Address | GlotPress page |
|------|--------|---------|----------------|
| `readme-de_DE.po` | German (`de`) | informal (du) | https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/de/default/ |
| `readme-de_DE_formal.po` | German (Formal) (`de/formal`) | formal (Sie) | https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/de/formal/ |
| `readme-es_ES.po` | Spanish (Spain) (`es`) | – | https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/es/default/ |
| `readme-fr_FR.po` | French (France) (`fr`) | – | https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/fr/default/ |
| `readme-uk.po` | Ukrainian (`uk`) | – | https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/uk/default/ |
| `readme-zh_CN.po` | Chinese (China) (`zh_CN`) | informal (你) | https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/zh-cn/default/ |
| `readme-zh_TW.po` | Chinese (Taiwan) (`zh_TW`) | formal (您) | https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/zh-tw/default/ |
| `readme-zh_HK.po` | Chinese (Hong Kong) (`zh_HK`) | formal (您) | https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/zh-hk/default/ |

Each file is an export of the project "Stable Readme (latest release)" with the `msgstr` filled in. Keep the `msgid`s and the GlotPress header unchanged.

Only `.po` files are kept here. The import accepts PO and MO, but a `.mo` carries no comments or context and can be generated from the `.po` at any time, so there is no reason to store one.

The `es_ES`, `fr_FR` and `uk` files were derived from the German export (same `msgid`s, translated with the plugin UI terms of `languages/gulo-link-in-bio-<locale>.po`). Before importing, re-export the "all current" strings of the locale and merge, so that strings that changed on translate.wordpress.org are not overwritten.

The `zh_CN`, `zh_TW` and `zh_HK` files follow the same pattern: `zh_CN` is translated directly with the plugin UI terms of `languages/gulo-link-in-bio-zh_CN.po`; `zh_TW` is derived from `zh_CN` (OpenCC s2t + GlotPress zh-tw glossary overrides, 「」 quotes, 您) and `zh_HK` is a copy of `zh_TW` with an adjusted header (HK glossary terms have no overlap with the plugin strings). They are AI drafts and need a native-speaker review before import.

The GlotPress pages exist only once the plugin is listed on WordPress.org and the readme has been parsed.

## Workflow after a release

The readme strings change with every release (new `readme.txt`, new changelog entries). Then:

1. **Export the strings** (once per locale)
   1. Log in at translate.wordpress.org and open the locale page, for example [German](https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/stable-readme/de/default/).
   2. At the bottom of the string list choose **Export**. Format: **Portable Object Message Catalog (.po)**. Select "all current" to get every string with its existing translation (recommended, so nothing is lost), or "only matching the filter" after you filtered the list (for example for "Untranslated").
   3. Save the file (for example `wp-plugins-gulo-link-in-bio-stable-readme-de.po`). Do the same on the `.../de/formal/` page for the formal locale; the formal export starts from the same strings but keeps the formal translations.
2. **Translate**
   1. Fill in the empty `msgstr` entries, and check the existing ones whose `msgid` changed (the skill `/translate-de` applies the style guide and glossary; informal = du, formal = Sie).
   2. Save the results here as `readme-<locale>.po` (names in the table above). Keep the order, comments and `msgid`s of the export; drop strings that are no longer in the export.
3. **Import** (once per locale)
   1. Log in with an account that may import: General Translation Editor (GTE) of the locale or Project Translation Editor (PTE) of the plugin. The plugin author can request PTE status in the Polyglots team.
   2. Open the locale page (table above) and choose **Import Translations** at the bottom. Format: Gettext PO. Status: "current" to approve the strings directly, "waiting" to let an editor approve them.
   3. Check the page: the imported strings are listed as current (or waiting) and the "Untranslated" count drops.
4. **Sync:** the import is propagated to the dev-readme project (the Polyglots FAQ describes the sync of dev and stable). Readme strings reach the plugin page almost immediately; the 90 % rule for language packs applies to the plugin strings only.
