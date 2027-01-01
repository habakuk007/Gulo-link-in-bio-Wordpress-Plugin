# Architecture

The plugin has no runtime dependencies and no build step. It stores one profile (with its social icon row) and a list of links in two options and renders them with its own page template. Composer (PHPCS, PHPUnit) and npm (ESLint, Stylelint) are used for development only.

## Files

```text
gulo-link-in-bio.php           entry point: plugin header, constants, requires, hooks
uninstall.php                  removes the options and the capabilities (roles and users)
includes/
  class-guloli-plugin.php      singleton boot class; activate and deactivate
  class-guloli-settings.php    GULOLI_Settings: get(), get_links(), sanitize callbacks
  class-guloli-blog.php        GULOLI_Blog: newest posts for the Blog section, 5-minute per-language transient, version-based flush
  class-guloli-presets.php     GULOLI_Presets: style preset definitions (admin picker data)
  class-guloli-social.php      GULOLI_Social: platform catalogue, social link sanitizing, SVG sprite
  social-platforms.php         default platform catalogue (returned array)
  class-guloli-admin.php       menu, Settings API registration, settings page, page cache purge
  class-guloli-social-meta.php Open Graph / Twitter Card tag builder + renderer
  class-guloli-seo-compat.php  Profile values into Rank Math, AIOSEO, SEOPress, TSF filters
  class-guloli-frontend.php    template registration, lazy assets, SEO meta, admin bar
templates/
  page-simple-bio-links.php    full HTML page (DOCTYPE to wp_footer)
  display.php                  profile, link navigation and footer partial
  social-links.php             social icon row partial (included by display.php)
assets/                        frontend.css, admin.css, admin.js (shipped)
assets/images/si/              one Simple Icons SVG per platform plus LICENSE.txt (shipped)
languages/                     .pot, .po and .mo files (shipped, except the .pot)
tests/                         PHPUnit unit tests (Brain Monkey) and integration tests (not shipped)
docs/                          this documentation (not shipped)
```

Everything that is not needed at runtime is listed in `.distignore` and stays out of the WordPress.org package.

## Classes

| Class | Role |
|-------|------|
| `GULOLI_Plugin` | Singleton. Loads the other classes, grants `guloli_manage_settings` to administrators and editors and `guloli_manage_design` to the design roles (filter `guloli_design_roles`, administrators only by default) on activation (and on `init`: on upgrade, when an administrator lacks one of them, and for any design role that lacks `guloli_manage_design`; the current user is refreshed in memory with `get_role_caps()`, never `add_cap()`, so nothing lands in usermeta), runs a one-time cleanup of caps that earlier builds wrote into usermeta (flag option `guloli_user_caps_cleaned`), removes both from the roles and from all users holding them directly on deactivation |
| `GULOLI_Settings` | Reads the options with defaults, decodes the links, holds the `sanitize_*` callbacks that guard data integrity; `sanitize_settings` enforces the capability split (see below) |
| `GULOLI_Presets` | The one-click style presets (Dark, Light, Minimal, Colorful, Glass): a constant map of existing design values plus translated labels; see [Style presets](#style-presets) |
| `GULOLI_Social` | The social platform catalogue (filter `guloli_social_platforms`), allowlist and URL sanitizing for `social_links`, the visible-links list, the inline SVG sprite and the brand/custom color CSS |
| `GULOLI_Admin` | Top-level menu (position 81), Settings API registration, the settings page with a "View page" link to the saved page (published pages only, otherwise a hint), the plugin action link; a "Documentation" link at the top of the page (`get_docs_url()` maps the user locale to the GitHub Pages guide `user/<lang>/` for en, de, fr, es and uk, English fallback; a plain link, the plugin never requests that host); purges page caches when the settings change; renders the design and technical sections only for `guloli_manage_design` and a read-only summary for everyone else |
| `GULOLI_SEO_Compat` | Feeds the profile title, description, image, type and noindex into Rank Math, AIOSEO, SEOPress and The SEO Framework through their filters (see below); pure value builders are static and unit-tested |
| `GULOLI_Social_Meta` | Builds and escapes the Open Graph / Twitter Card tags; also renders the robots/description meta and the JSON-LD block (`Person` with `image`, or `Organization` with `logo`, by the `profile_type` setting; both list the visible http(s) social links of `rel_me` platforms as `sameAs`); `og:type` is `profile` for a person and `website` for an organization; detects Yoast and other SEO plugins so no duplicate tags are printed (with another SEO plugin, robots, description and JSON-LD are skipped too; with Yoast, only `og:image:alt` and the JSON-LD are printed, see [Yoast SEO](#yoast-seo)); `twitter:card` is `summary`, as the only image is the square profile image; the detection can be overridden with the `guloli_social_meta_seo_plugin` filter |
| `GULOLI_Frontend` | Replaces the template of the selected page (and unhooks core's block-theme viewport tag, as the template prints its own), enqueues the stylesheet and the inline custom properties, prints SEO and Open Graph meta, sets the document title (profile name; the site name is dropped when it equals the profile name), integrates with Yoast SEO |

### Social meta filter

`guloli_social_meta_seo_plugin` filters the detected SEO plugin (`''` none, `'yoast'`, `'other'`). Return `'other'` to stop the plugin printing social tags, for example when Slim SEO or SmartCrawl handles them:

```php
add_filter( 'guloli_social_meta_seo_plugin', fn() => 'other' );
```

### Yoast SEO

With Yoast SEO active the plugin prints no description or social tags of its own; it hands the profile values to Yoast through its filters, so each tag appears once. Values set for the page in Yoast win.

| Yoast hook | On the lib page |
|------------|-----------------|
| `wpseo_title` | Profile name plus ` - ` and the site name (site name dropped when equal); left alone when the page has a Yoast SEO title (`_yoast_wpseo_title`) |
| `wpseo_opengraph_title` | Profile name; left alone when the page has a Yoast social title |
| `wpseo_opengraph_type` | `profile` for a person, `website` for an organization (`profile_type` setting) |
| `wpseo_robots` | `noindex` when the "noindex" setting is on |
| `wpseo_metadesc` | Profile bio, unless the page has a Yoast meta description (`_yoast_wpseo_metadesc`) |
| `wpseo_opengraph_desc` | Profile bio, unless the page has a Yoast social description (`_yoast_wpseo_opengraph-description`) or meta description. Yoast fills this value from the page content when nothing is set, so an empty check is not enough |
| `wpseo_enhanced_slack_data` | Emptied: no "Written by" / "Est. reading time" labels on a link page |
| `wpseo_breadcrumb_links` | The last crumb (the page itself, also in the `BreadcrumbList` schema) is named after the profile |
| `wpseo_add_opengraph_additional_images` | Adds the profile image only when Yoast found no image for the page (social image, featured image, content image); it then beats Yoast's site-wide default image |
| `wpseo_twitter_card_type` | `summary` when the profile image was added above |

Yoast prints no `og:image:alt`, so the plugin prints it itself, only when Yoast's `og:image` is the profile image. The JSON-LD Person or Organization block is printed as before.

### Rank Math, AIOSEO, SEOPress, The SEO Framework

`GULOLI_SEO_Compat` hands the profile values to these plugins through their own filters, so each tag appears once and describes the profile. Every callback does nothing outside the link-in-bio page, or when `guloli_social_meta_seo_plugin` does not report `'other'` (so returning `''` is the opt-out). Unlike Yoast, the profile values always win over the page's own values (except the TSF title and description, which only replace TSF's generated values). With an empty profile value the SEO plugin's value is kept. The plugin prints no social tags, robots, description or JSON-LD itself here.

| Plugin | Filters used | Notes |
|--------|--------------|-------|
| Rank Math | `rank_math/frontend/title`, `.../description`, `.../robots`, `rank_math/opengraph/{facebook/og_title,facebook/og_description,facebook/og_type,twitter/twitter_title,twitter/twitter_description,facebook/image,twitter/image,twitter/card_type}`, `rank_math/opengraph/type` | Robots is an array; `index` becomes `noindex` |
| All in One SEO | `aioseo_title`, `aioseo_description`, `aioseo_robots_meta`, `aioseo_facebook_tags`, `aioseo_twitter_tags` | The tag filters get a map (`og:title`, `og:image`, `twitter:card`, ...); a replaced image drops `og:image:width/height/secure_url`. Key names read from the plugin source |
| SEOPress | `seopress_titles_title`, `seopress_titles_desc`, `seopress_titles_robots`, `seopress_social_og_title`, `..._og_desc`, `..._og_type`, `..._og_thumb`, `..._twitter_card_summary`, `..._twitter_card_title`, `..._twitter_card_desc`, `..._twitter_card_thumb` | The social and robots filters receive the whole `<meta>` tag, so replacements are built and escaped here |
| The SEO Framework 5.x | `the_seo_framework_title_from_generation`, `the_seo_framework_generated_description`, `the_seo_framework_robots_meta_array`, `the_seo_framework_meta_render_data` | TSF has no filter for og:type, og:title, twitter:card or the image URL; those are rewritten in the render data (entries with `attributes` `property`/`name` and `content`) |

No `og:image:alt` is added for these plugins. Not verified against a running install: the filters were read from the plugins' documentation and source, and the unit tests use the documented shapes.

### Other social-sharing plugins and themes

Plugins and themes that print their own `og:*` / `twitter:*` tags on every singular page are not switched off: no clash with a named plugin or theme has been reproduced, and no documented filter was found. Jetpack and Jetpack Social are handled in `GULOLI_Frontend`. Add a switch-off only after reproducing a clash and finding the filter in the plugin's source.

## Data flow

1. The administrator saves the settings page. The Settings API checks the nonce and the capability, the `sanitize_*` callbacks clean every value, and the result is stored in `guloli_settings` (profile and colors) and `guloli_links` (a JSON string).
2. `update_option_guloli_settings` runs `GULOLI_Admin::purge_page_cache()`, which clears the object cache entry of the page and the caches of six known caching plugins.
3. On a request, `GULOLI_Frontend::is_lib_page()` compares the page ID in `guloli_settings['page_id']` with the current page. Only on that page `template_include` returns `templates/page-simple-bio-links.php`.
4. The same check gates `maybe_enqueue_assets()`: the stylesheet and the inline CSS custom properties (`wp_add_inline_style()`) are loaded on that page only.
   With the opt-in `clean_mode` setting, `maybe_clean_assets()` additionally dequeues every other style and script on that page. It runs at the latest priority on `wp_enqueue_scripts`, `wp_print_styles` and `wp_print_scripts`, and early on `wp_print_footer_scripts`, so late enqueues are caught too. Kept: handles starting with `guloli-`, the admin bar (`admin-bar`, `hoverintent-js`, `dashicons`) and anything added through the `guloli_clean_mode_keep_handles` filter (array of handles, e.g. an analytics or consent script). Assets printed without the queue (inline scripts from `wp_head` actions, the emoji and global-styles output) are not touched.
5. The template reads the settings and the links, and `display.php` prints the profile, the navigation and the footer, escaping every value late. `GULOLI_Settings::get_visible_items()` removes inactive items and headings that have no visible link below them; headings render as `<li><h2 class="lib-heading">` inside the links list, so the skip link and the list structure stay intact. Profile, social row and links sit in one `<main class="lib-main">` landmark; the skip link comes before it and the `<footer>` after it. A profile image from the Media Library is printed with `wp_get_attachment_image()` at about 192 px (2x the slot) with `srcset`/`sizes`, the attachment alt text, `loading="eager"` and `fetchpriority="high"`; an external image URL keeps a plain `<img>`, and AMP requests get `<amp-img>`.

### Blog section

- `GULOLI_Blog::get_posts( $count )` returns `{title, url}` for the newest published posts (post type `post`, no password-protected posts, sticky posts not pinned). The query runs with `no_found_rows` and without meta/term cache priming. The 20 newest posts are cached for 5 minutes and sliced to `blog_count`, so one transient serves every count. The transient name is `guloli_blog_posts_` plus an MD5 of the locale (`determine_locale()`), the language code and the cache version, so a multilingual site never serves one language's posts to another. The language code comes from Polylang (`pll_current_language()`, also passed to the query as `lang`) or WPML (the `wpml_current_language` filter, which filters the query itself); neither is required, and TranslatePress or plain locale switching are covered by the locale. Flushing bumps the option `guloli_blog_cache_version` (not autoloaded) instead of deleting single transients, which makes the entries of all locales unreachable at once; they expire after the TTL. Titles are stripped of tags and URLs come from `get_permalink()` (the `guid` is not reliable). The hooks `save_post`, `delete_post`, `trashed_post` and `untrashed_post` bump the cache version (only for the `post` type, not for revisions or autosaves); a page cache in front of the site keeps serving the old list until it expires or is purged; `uninstall.php` removes the version option and all `guloli_blog_posts_*` transients.
- `display.php` renders `<section class="lib-blog" aria-labelledby>` with an `<h2 class="lib-blog-heading">` and a `<nav aria-label="Blog posts">` after the links list and before a social row placed below the links. Posts use the same `lib-link-btn` markup as manual links. With `blog_open_in_new_tab` they get `target="_blank"`, `rel="noopener noreferrer"` and the "(opens in new tab)" label. Nothing is rendered when the section is off or there are no posts; an empty heading falls back to the translated "Blog".
- Capability split: `blog_enabled`, `blog_count` and `blog_section_label` are content (which posts the page shows and under which heading; editors); `blog_open_in_new_tab` is a link-behavior option like `links_open_new_tab` and needs `guloli_manage_design`.

### Social icon row

- The catalogue (`includes/social-platforms.php`) maps a platform ID to name, group, brand color, icon file, allowed URL schemes, a placeholder and `rel_me` (default `true`; `false` for WhatsApp, Telegram, Discord, Signal, Slack, E-mail and RSS, which are chats, invites, channels or feeds rather than profiles). `GULOLI_Social::get_platforms()` passes it through the `guloli_social_platforms` filter and normalizes the result; an added platform may set `icon` (a file name in `assets/images/si/`) or `icon_file` (absolute path to an `.svg`). The generic names "Website", "E-mail", "RSS / Atom feed" and "Amazon storefront" go through `__()`; brand names do not. The file is loaded on every `get_platforms()` call, not cached, so the names follow the locale active at that moment; do not call it before `init`.
- The admin page (`render_social_section()` and `admin.js`) keeps the list as sortable rows; a grouped, collapsible picker adds a platform. The rows are serialized to JSON into `guloli_settings[social_links]` on submit and sanitized by `GULOLI_Social::sanitize_links()`.
- On the frontend, `display.php` includes `social-links.php` below the profile or below the links. `GULOLI_Frontend::output_social_sprite()` prints one inline `<svg>` sprite in `wp_footer` containing only the icons in use; the links reference it with `<use href="#si-<platform>">`. Social links of platforms with `rel_me` have `rel="me noopener"`, the others `rel="noopener"` (plus `noreferrer` with the new-tab option), so fediverse profile verification works with both settings. Only `rel_me` platforms are listed as `sameAs`.
- Platforms whose logo could not be bundled (Beehiiv, Hubzilla, BookWyrm) use the generic `website` icon. Icons may have their own `viewBox` (Friendica, Funkwhale); the sprite builder copies a plain four-number `viewBox`, otherwise 24x24.

## Options

| Option key | Type | Content |
|------------|------|---------|
| `guloli_settings` | array | `heading_description_align` (`center`/`left`, default `center`; design key), `profile_type` (`person`/`organization`, default `person`), `profile_name`, `profile_bio`, `profile_image`, `profile_image_link` (`none`/`home`/`custom`, default `none`; makes the profile image a link that opens in the same tab, ignoring `links_open_new_tab`), `profile_image_link_url` (http/https URL, used for `custom`; an empty or rejected one is saved as `none` with a warning on the settings page), `background_type` (`gradient`/`solid`/`image`), `background_image` (Media Library attachment ID, `0` = none; used when the type is `image`, shown with an automatic overlay: `GULOLI_Frontend::overlay_for()` picks a black or white overlay and the lowest opacity (0.40 to 0.85) that gives the profile text 4.5:1 on the worst-case photo (white under black, black under white); mid-tone text colors cannot reach that and the settings page shows a warning. The `large` size is used below 1025 px and `full` from 1025 px, filterable with `guloli_background_image_size`), `background_color`, `gradient_start`, `gradient_end`, `button_style`, `links_open_new_tab` (link buttons get `target="_blank"` and the "(opens in new tab)" label; default on), `button_bg_color`, `button_text_color`, `profile_text_color`, `page_id`, `seo_noindex`, `clean_mode` (default off), `social_enabled`, `social_position` (`below-profile`/`below-links`), `social_icon_size` (`sm`/`md`/`lg`), `social_icon_style` (`mono`/`brand`/`custom`), `social_icon_color`, `social_open_new_tab`, `social_links` (ordered list of `{platform, url, enabled}`; no extra option key), `blog_enabled` (default off), `blog_count` (1-20, default 5), `blog_section_label` (default empty; the template then shows the translated "Blog"), `blog_open_in_new_tab` (default off) |
| `guloli_links` | string (JSON) | list of `{type, title, url, active, description}`; `type` is `link` (default when absent) or `heading` (`url` is always empty; optional plain-text `description`, stored only when filled, and `title` may then be empty) |

## Capabilities and the settings split

One settings page, two capabilities:

| Capability | Held by | Keys in `guloli_settings` (and `guloli_links`) |
|------------|---------|-----------------------------------------------|
| `guloli_manage_settings` | Administrators, editors | Content: `profile_name`, `profile_bio`, `profile_image`, `profile_image_link`, `profile_image_link_url`, `social_enabled`, `social_links`, `blog_enabled`, `blog_count`, `blog_section_label`, and the links list (`guloli_links`). Also required to open the page |
| `guloli_manage_design` | Administrators, plus the roles from `guloli_design_roles` | Design and technical: `page_id`, `profile_type`, `links_open_new_tab`, all appearance keys (`background_type`, `background_image`, `background_color`, `gradient_*`, `button_*`, `profile_text_color`), `heading_description_align`, `social_position`, `social_icon_*`, `social_open_new_tab`, `blog_open_in_new_tab`, `imprint_url`, `privacy_url`, `seo_noindex`, `clean_mode` |

The filter `guloli_design_roles` (default `array( 'administrator' )`) names the roles that get `guloli_manage_design`. `GULOLI_Plugin` applies it on activation and on every `init`, so add it when a plugin or theme loads. Administrators are always included, non-string and unknown role slugs are ignored, and only `guloli_manage_design` is granted: a role other than administrator or editor also needs `guloli_manage_settings` to open the page. The grant is stored in the roles table and is not revoked when a role leaves the filter; deactivation and uninstall remove both capabilities from every role.

The key lists live in `GULOLI_Settings` (`CONTENT_KEYS`, `CAP_CONTENT`, `CAP_DESIGN`). A user without `guloli_manage_design` sees an editable content form plus a closed `<details>` with a read-only summary of the design values (no disabled inputs): `GULOLI_Admin::render_design_preview()` draws an approximate SVG picture of the page (background incl. image and overlay, text, buttons, social row), and `GULOLI_Admin::get_summary_groups()` lists the values as text in the groups Gulo Link-in-Bio Page, Appearance, Links, Social Links, Legal and SEO. Only values that apply are listed (the background rows follow the background type; the custom icon color only shows with the custom icon style). `assets/js/admin.js` initializes the color pickers only when `guloAdmin.canDesign` is true. Sites that want editors to keep design access can grant `guloli_manage_design` with a role-editor plugin.

## Style presets

`GULOLI_Presets::PRESETS` maps a preset id to values of existing design settings only: `background_type`, `gradient_start`, `gradient_end`, `background_color`, `profile_text_color`, `button_style`, `button_bg_color`, `button_text_color`. There is no new option, no stored preset id and no per-preset layout.

- **Admin only, no save.** `GULOLI_Admin::render_presets()` prints one plain `<button>` per preset at the top of the Appearance section, inside the `guloli_manage_design` block; `enqueue_assets()` localizes the preset data (`guloAdmin.presets`) only for that capability, so Editors get neither the buttons nor the data. A click runs `applyPreset()` in `assets/js/admin.js`, which sets the color pickers (`wpColorPicker( 'color', hex )`), the background type and the button style, and announces the result through `wp.a11y.speak()` plus a visible status line. Nothing is stored until the user saves; the normal `sanitize_settings()` path (hex colors, allowlisted enums, capability split) then applies, so a preset can never write more than a hand-edited form could.
- **Background.** Presets use a gradient or solid background and switch `background_type` away from `image`. They never touch `background_image`, so the chosen photo is kept and returns when the user selects "Image" again. Both color pairs (gradient and solid) are always filled so a later switch of the background type still looks coherent.
- **Contrast.** Every preset meets WCAG AA (4.5:1): the profile text on each background color, and the button text on the button background. For the glass button style the profile text is checked over the page color tinted with the button color at the hover opacity (28%). `Test_GULOLI_Presets` checks this for all presets, so a new preset that fails breaks the build.
- **Adding a preset.** Add an entry to `PRESETS` and a label in `get_labels()` (and translate it). Keep all eight keys, and use a gradient or solid background.

## Constants

`GULOLI_VERSION`, `GULOLI_PLUGIN_FILE`, `GULOLI_PLUGIN_DIR`, `GULOLI_PLUGIN_URL`, `GULOLI_PLUGIN_BASENAME`, all defined in `gulo-link-in-bio.php`.

## Conventions that must not change

- The option names `guloli_settings` and `guloli_links`: renaming loses saved data.
- The template path `templates/page-simple-bio-links.php`: it is hardcoded in `GULOLI_Frontend::load_template()`.
- The prefixes `GULOLI_` (classes) and `guloli_` (functions, hooks, globals, options).
- The capability slugs `guloli_manage_settings` and `guloli_manage_design`: they are stored in the roles table, renaming them silently locks users out.

## Tests and tooling

`composer run test:unit` runs the unit tests without WordPress (Brain Monkey). `composer run test` runs the integration tests and needs a WordPress test environment. `composer run lint:php` runs WPCS, `npm run lint:js` and `npm run lint:css` check the assets. See [CONTRIBUTING.md](../../CONTRIBUTING.md).

### Dependency updates

Dependabot checks the npm, Composer, GitHub Actions and pip (`requirements-docs.txt`) dependencies every week (`.github/dependabot.yml`) and opens pull requests against `develop`. Minor and patch updates are grouped into one pull request per ecosystem; each major update gets its own. Two groups also include major updates, because their packages depend on each other: the `stylelint*` packages and all packages in `requirements-docs.txt`. Security updates are a separate repository setting and do not wait for the weekly run.

No pull request check builds the docs site. Before merging an update of `requirements-docs.txt`, build it locally: `pip install -r requirements-docs.txt` and `bash .github/scripts/build-docs.sh _site`. The workflows `docs-pages.yml`, `deploy.yml` and `release-zip.yml` do not run on pull requests either, so read the release notes of an action that is only used there before merging its update.

### PHP versions

The plugin declares `Requires PHP: 7.4` and uses no PHP 8-only syntax; `phpcompatibility` and the PHP 7.4 lint job guard that. The PHP versions per job are listed in the matrices of `.github/workflows/ci.yml`; lint, unit and integration tests all include 8.6. The PHP 8.6 jobs are marked `experimental` (`continue-on-error`) while 8.6 is not stable: a red 8.6 job does not fail the workflow, but read it. Remove the flag once 8.6 is stable and the jobs are green.

Observed result (first CI run of PR #68): `shivammathur/setup-php` installs PHP 8.6, and all three 8.6 jobs (PHPCS, unit tests, integration tests on WordPress latest) passed. Composer resolves against `config.platform.php` 7.4, so the dev tools install on any PHP. A review of the plugin code found no removed or deprecated PHP functions, casts or syntax. A passing job proves the tools run and the tests pass; it does not prove the absence of deprecation notices, because PHPUnit reports them without failing the run unless it is configured to. Both PHPUnit configs follow the PHPUnit 9.6 schema that `composer.json` pins (`^9.6`), so runs print no validation warning (#76). PHPUnit 9.6 needs no option to show deprecations: PHP prints them (`PHP Deprecated: ...`) while the run stays green. Failing the run on deprecations (`convertDeprecationsToExceptions="true"`) is not enabled, because WordPress core and vendor code can trigger notices the plugin cannot fix; enable it only after a PHP 8.6 run shows plugin-owned deprecations.

Known blockers on PHP 8.6 (add new ones here):

- None observed. The dev tools are pinned to older majors (PHPUnit 9.6, WPCS 3, PHPCompatibility 9, `wp-cli-bundle`) and may lag behind new PHP versions. If an 8.6 job fails inside `vendor/`, it is a dev-tool blocker, not a plugin problem.
