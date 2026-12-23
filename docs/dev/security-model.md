# Security model

This page states what the plugin guarantees and what it trusts. It contains no exploit details. To report a problem, follow [SECURITY.md](../../SECURITY.md); please do not open a public issue.

## Trust boundaries

| Source | Trusted? | Handling |
|--------|----------|----------|
| Administrator (settings page) | Yes, but input is validated | Settings API with nonce, capability checks `guloli_manage_settings` and `guloli_manage_design`, a `sanitize_*` callback per field |
| Editor (settings page) | Partly: content only | Same, but `guloli_manage_design` is missing, so design and technical options are kept as stored |
| Visitor (URL and form values) | **No** | The plugin reads no visitor input; the page shows stored settings only |
| Other plugins and the theme | Not controlled | Output is escaped at the point of printing |

## Guarantees

- **Capability.** Every write goes through the Settings API and requires `guloli_manage_settings`, which only administrators and editors hold. `manage_options` is never used: the filter `option_page_capability_guloli_settings_group` replaces the `manage_options` default that `wp-admin/options.php` checks when saving, so editors can save as well as open the page.
- **Content/design split.** `guloli_manage_design` (administrators only, unless code on the site adds roles with the `guloli_design_roles` filter) guards the design and technical options: page assignment, appearance, profile type, social styling, legal URLs and noindex. The boundary is `GULOLI_Settings::sanitize_settings()`, not the hidden form fields: without the capability it starts from the stored value and replaces only the content keys (`profile_name`, `profile_bio`, `profile_image`, `social_enabled`, `social_links`, `blog_enabled`, `blog_count`, `blog_section_label`), so a hand-crafted POST cannot change an admin-only key. The decision depends on the capability, not on which keys were posted, because an unchecked checkbox is not posted at all. The links list (`guloli_links`) is content and stays editable for editors. The split applies to any save that runs through the registered sanitize callback while no administrator is logged in; `register_setting()` runs on `admin_init` only, so WP-CLI, cron and seeding via `update_option()` are not affected, but keep that in mind if the registration moves. Style presets (see [architecture](architecture.md#style-presets)) are a client-side shortcut that fills form fields; they are rendered and localized only with `guloli_manage_design` and add no write path, so the split above is unchanged. The editor path keeps unknown or legacy stored keys as they are and never prunes the option.
- **Sanitizing.** Text uses `sanitize_text_field()`, URLs `esc_url_raw()`, colors `sanitize_hex_color()`, the background type and button style an allowlist. The background image is stored as an attachment ID: `absint()` plus `wp_attachment_is_image()`, anything else becomes `0`. On output the URL comes from `wp_get_attachment_image_url()`, goes through `esc_url()`, and quotes, backslashes and whitespace are removed before it is placed inside `url("…")` in the inline CSS. Links are validated one by one and stored as JSON with `wp_json_encode()`. Social links are validated against the platform allowlist (unknown IDs are dropped), each URL against the schemes its platform allows (`http`/`https`, `mailto` for e-mail only; `javascript:` and similar are rejected), duplicates and empty URLs are dropped, and the list is capped at 100 entries. The enum settings of the icon row use allowlists and the custom color `sanitize_hex_color()`.
- **Escaping.** Every value is escaped late: `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`. The inline CSS custom properties are built from escaped values and passed through `wp_strip_all_tags()`.
- **Icon sprite.** Icons are read from bundled files (or a file path added through the `guloli_social_platforms` filter, `.svg` only) and reduced to their `<path>` data, which is re-printed through `esc_attr()`; no markup from the file is printed verbatim. Brand colors are validated 6-digit hex values from the catalogue.
- **No inline script or style tags.** CSS custom properties are added with `wp_add_inline_style()`; there is no inline JavaScript.
- **External links.** Links that open in a new tab announce "(opens in new tab)".
- **No remote assets.** All CSS and JavaScript are bundled; nothing is loaded from a CDN. The plugin sends no data to external servers and stores no data about visitors.
- **Assets only where needed.** The frontend stylesheet loads on the selected page only.
- **Capabilities live in roles, never in usermeta.** The upgrade repair in `GULOLI_Plugin::init()` adds the caps to the roles (the Administrator role, plus `guloli_manage_design` for the roles from `guloli_design_roles`) and refreshes the already loaded current user in memory with `WP_User::get_role_caps()`; it never calls `WP_User::add_cap()`, which would write the caps into the user's own `wp_capabilities` usermeta where they survive demotion (a demoted editor would keep `guloli_manage_design` and bypass the split), deactivation and deletion. Earlier builds (0.5.0 for `guloli_manage_settings`, 1.0.0 development builds for both) did write them. A one-time cleanup (option `guloli_user_caps_cleaned`) removes `guloli_manage_design` from every user that holds it directly and `guloli_manage_settings` from administrators and editors (redundant, they get it via the role); a user with another role who holds `guloli_manage_settings` directly is left alone because a site admin may have granted it on purpose.
- **Uninstall and deactivation.** `uninstall.php` removes the options (including the cleanup flag) and both capabilities from the roles and from every user that holds them directly, on every site of a multisite network. Deactivation removes the capabilities from the roles and from every user of the current site.

## What the visitor's browser contacts

Besides your site, the browser contacts only servers the administrator entered: the profile image URL and the link targets. The plugin itself makes no outbound requests.

The GitHub Pages documentation site is separate from the plugin. Its pages load no external fonts or CDN assets and a cookieless, self-hosted Matomo snippet (`https://statistik.trumpkin.de/`, Site ID 30) from `docs/javascripts/matomo.js`. [`docs/de/datenschutz.md`](../de/datenschutz.md) is its privacy notice with the opt-out; the Impressum links to the maintainer's site. None of this is part of the plugin or the release ZIP.

## Reviewing a change

When a change prints a stored value, reads request data or changes a `sanitize_*` callback, run the review of `/wp-security-review` and keep the unit tests for `GULOLI_Settings` green.
