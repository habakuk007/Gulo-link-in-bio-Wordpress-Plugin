# Administrator guide

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

For site administrators who install, secure and extend Gulo Link-in-Bio. Everyday settings are in the [user guide](../../user/en/README.md); CSS changes are in the [Styling API](../../dev/styling.md).

## Contents

- [Requirements](#requirements)
- [Who can change the settings](#who-can-change-the-settings)
- [Stored data](#stored-data)
- [Backup, migration and reset](#backup-migration-and-reset)
- [Caching](#caching)
- [SEO plugins and link previews](#seo-plugins-and-link-previews)
- [Filters provided by the plugin](#filters-provided-by-the-plugin)
- [WordPress and third-party hooks the plugin uses](#wordpress-and-third-party-hooks-the-plugin-uses)
- [Customizing the look](#customizing-the-look)
- [Privacy and network access](#privacy-and-network-access)
- [Troubleshooting](#troubleshooting)

## Requirements

See `readme.txt` for the supported WordPress and PHP versions. The plugin needs no extra PHP extensions, no cron job and no external service.

## Who can change the settings

The settings page (**Gulo Link-in-Bio** in the admin menu) and saving it are protected by two capabilities, not by `manage_options`:

| Capability | Granted to | What it allows |
|------------|------------|----------------|
| `guloli_manage_settings` | Administrator, Editor | Open the settings page, save it, and edit the **content**: profile name, bio, profile image, the list of links, and the social icon row on or off together with the social links. |
| `guloli_manage_design` | Administrator | The **design and technical** options: the selected page, profile type, appearance (background with gradient, solid color or image, button style and colors, profile text color), "open links in a new tab", social icon position, size, style, color and new-tab option, imprint and privacy URLs, `noindex` and clean mode. |

A user with `guloli_manage_settings` but without `guloli_manage_design` (an Editor by default) sees the content form and, below it, a closed section **Design & technical settings (managed by administrators)** with the current values as read-only text. The split is enforced on the server when the settings are saved: the design and technical values stay as stored even if a request contains different ones. The links list is content and stays editable for Editors.

What happens to the capabilities:

| Event | What happens to the capability |
|-------|--------------------------------|
| Activation | `guloli_manage_settings` is granted to the roles **Administrator** and **Editor**, `guloli_manage_design` to **Administrator** only. |
| Any page load (`init`) | Both are granted again to Administrators if one is missing, for example after an upgrade from an older version. Roles added with the `guloli_design_roles` filter get `guloli_manage_design`. |
| Deactivation | Both are removed from all roles. Editors lose access until the plugin is activated again. |
| Deletion (uninstall) | Both are removed from all roles. |

To give the access to another role, add the capability to it, for example in a small plugin or `functions.php` of a child theme:

```php
add_action(
    'init',
    function () {
        $role = get_role( 'author' );
        if ( $role && ! $role->has_cap( 'guloli_manage_settings' ) ) {
            $role->add_cap( 'guloli_manage_settings' ); // Stored in the database.
        }
    }
);
```

Note: deactivating or deleting the plugin removes both capabilities from all roles, including a capability you added yourself. To take it away from a role while the plugin stays active, use `$role->remove_cap( 'guloli_manage_settings' )`.

To take the access away from Editors, remove the capability from the role `editor`. The plugin grants it again on the next activation, not on every page load (on page load `guloli_manage_settings` is only re-checked for Administrators).

Editors can edit the content of the link-in-bio page (profile name, bio, image, links and social icons) but not its design. The page itself (publish state, template, delete) is a normal WordPress page and follows the usual page permissions.

### Give a role design access

To let a role change the design and technical settings as well, give it `guloli_manage_design` in addition to `guloli_manage_settings`. With a role-editor plugin (for example Members or User Role Editor), tick both capabilities for the role. In code, for example in a small plugin or `functions.php` of a child theme:

```php
add_action(
    'init',
    function () {
        $role = get_role( 'editor' );
        if ( $role && ! $role->has_cap( 'guloli_manage_design' ) ) {
            $role->add_cap( 'guloli_manage_design' ); // Stored in the database.
        }
    }
);
```

`guloli_manage_design` alone does not open the settings page; the role needs `guloli_manage_settings` too.

Instead of adding the capability yourself, you can name the roles in the `guloli_design_roles` filter (since 1.1.0). The plugin then grants `guloli_manage_design` to them, also without re-activation:

```php
add_filter(
    'guloli_design_roles',
    function ( $roles ) {
        $roles[] = 'editor';
        return $roles;
    }
);
```

Add the filter at the top level of a plugin or `functions.php`, not inside a later hook. Administrators always keep the capability. The grant is stored in the database: removing a role from the filter does not take the capability away, use `$role->remove_cap( 'guloli_manage_design' )` for that. Deactivating or deleting the plugin removes both capabilities from all roles.

## Stored data

All data is in two rows of the `wp_options` table. Do not rename them; renaming loses the saved data.

| Option | Type | Content |
|--------|------|---------|
| `guloli_settings` | array | Page ID, profile, colors, background, button style, legal URLs, SEO, social icon row and the social links |
| `guloli_links` | JSON string | The list of links and headings: `title`, `url`, `active` (and `type` for headings); headings can have a `description` |

The plugin creates no custom tables and no post meta, and sets no cookies or transients. Every value is sanitized when it is saved and escaped when it is printed.

## Backup, migration and reset

With WP-CLI:

```bash
# Export
wp option get guloli_settings --format=json > guloli-settings.json
wp option get guloli_links > guloli-links.json

# Import on another site
wp option update guloli_settings --format=json < guloli-settings.json
wp option update guloli_links "$(cat guloli-links.json)"
```

After the import, open the settings page once and check the **Page** field: the page ID of the other site is usually wrong. Select the page of this site and save. The profile image is a URL; upload the image again on the new site or fix the URL.

The options are part of every database backup and every standard site migration tool. Deleting the plugin (not just deactivating it) removes both options. Deleting does not remove your pages or the Media Library images.

To reset to defaults without deleting the plugin, delete the options and reactivate:

```bash
wp option delete guloli_settings guloli_links
wp plugin deactivate gulo-link-in-bio && wp plugin activate gulo-link-in-bio
```

## Caching

After every save the plugin clears the cached copy of the selected page:

- the WordPress object cache of the post,
- WP Super Cache, WP Rocket, W3 Total Cache and WP Fastest Cache (through their PHP functions),
- LiteSpeed Cache (action `litespeed_purge_post`) and Cache Enabler (action `cache_enabler_clear_page_cache_by_post`).

Server-level caches (nginx FastCGI cache, Varnish, Cloudflare and other CDNs, hosting page caches) are not cleared. Clear them after a change, or exclude the link-in-bio page from the cache. If the page changed its **Page** selection, both the old and the new page are cleared.

Link previews on social networks are cached by the networks themselves. After changing the name, bio or image, use the network's debugger or re-share tool to refresh the preview.

## SEO plugins and link previews

The plugin prints a title, description, robots tag, Open Graph and Twitter Card tags and a JSON-LD block (`Person` or `Organization`) on the link-in-bio page only. It detects other SEO plugins:

| Active plugin | Behavior |
|---------------|----------|
| none | The plugin prints everything. |
| Yoast SEO | Yoast prints the tags; the plugin feeds the profile name, bio and image into Yoast's filters and adds `og:image:alt` and the JSON-LD. Values you set for the page in Yoast win. |
| Rank Math, All in One SEO, SEOPress, The SEO Framework | The plugin prints no robots, description, social tags or JSON-LD, to avoid duplicates. Set "noindex" and the previews in that plugin. |
| Jetpack, Jetpack Social | Their Open Graph output is switched off on the link-in-bio page. |

For an SEO plugin the detection does not know (for example Slim SEO or SmartCrawl), use the filter `guloli_social_meta_seo_plugin` below.

## Filters provided by the plugin

The plugin has no custom actions. The filters most sites need are described here.

### `guloli_social_platforms`

Filters the catalogue of social platforms: the list shown under **Add a platform** and used to validate and draw the icons. Use it to add a platform, remove platforms you do not want, or change a name or color.

```php
apply_filters( 'guloli_social_platforms', array $platforms ): array
```

`$platforms` is an array keyed by a platform ID (lowercase letters, digits, `_` and `-`). Each entry:

| Key | Type | Meaning |
|-----|------|---------|
| `name` | string | Label in the platform list (required; entries without it are dropped) |
| `group` | string | One of `mainstream`, `video`, `fediverse`, `messaging`, `creator`, `developer`, `music`, `writing`, `visual`, `shopping`, `universal`, `other`. Unknown values become `other`. |
| `color` | string | Brand color as 6-digit hex, with or without `#`. Used by the **Brand colors** mode. Invalid values become `6b7280`. |
| `icon` | string | File name without `.svg` in `assets/images/si/`. Defaults to the platform ID. |
| `icon_file` | string | Absolute path to your own `.svg` file. Only `<path>` elements are used. |
| `protocols` | string[] | Allowed URL schemes, default `http`, `https` (`mailto` for e-mail). `javascript`, `data` and `vbscript` are always removed. |
| `placeholder` | string | Example URL shown in the input field |
| `rel_me` | bool | Whether the link is another profile of the page owner (default `true`). `false` drops `rel="me"` and the `sameAs` entry; use it for chats, group invites, channels and feeds. |

Examples:

```php
// Add a platform with your own icon.
add_filter(
    'guloli_social_platforms',
    function ( $platforms ) {
        $platforms['myforum'] = array(
            'name'        => 'My Forum',
            'group'       => 'messaging',
            'color'       => '0b7285',
            'icon_file'   => plugin_dir_path( __FILE__ ) . 'icons/myforum.svg',
            'placeholder' => 'https://forum.example.com/u/',
        );
        return $platforms;
    }
);

// Remove platforms.
add_filter(
    'guloli_social_platforms',
    function ( $platforms ) {
        unset( $platforms['twitter'], $platforms['facebook'] );
        return $platforms;
    }
);
```

Notes:

- The filter runs on every call, so it must be fast and must not call `__()` before the `init` hook (WordPress 6.7 and later warn about translations loaded too early). Add your filter early, for example on `plugins_loaded`, but build translated names only inside the callback.
- A saved link whose platform you later remove is no longer shown and is dropped the next time the settings are saved.
- Icons are inlined into the page as an SVG sprite from the allowed `<path>` data. Strokes, gradients and other shapes in your file are ignored, so convert them to filled paths first. See [Social icons](../../dev/social-icons.md).

### `guloli_social_meta_seo_plugin`

Overrides the detected SEO plugin for the social meta tags.

```php
apply_filters( 'guloli_social_meta_seo_plugin', string $detected ): string
```

| Return value | Effect |
|--------------|--------|
| `''` | No SEO plugin: the plugin prints its own tags |
| `'yoast'` | Treat like Yoast SEO: only `og:image:alt` is printed |
| `'other'` | Print no social tags and no robots, description or JSON-LD |

Any other value is ignored and the detected value is used.

```php
// Slim SEO or SmartCrawl prints the tags: stop the duplicates.
add_filter( 'guloli_social_meta_seo_plugin', fn() => 'other' );
```

### `guloli_design_roles`

Filters the roles that get `guloli_manage_design` (since 1.1.0). `$roles` is a list of role slugs, default `array( 'administrator' )`.

```php
apply_filters( 'guloli_design_roles', array $roles ): array
```

See [Give a role design access](#give-a-role-design-access) for an example.

## WordPress and third-party hooks the plugin uses

Useful when you debug a conflict or want to unhook something.

| Hook | Purpose |
|------|---------|
| `template_include` | Loads `templates/page-simple-bio-links.php` for the selected page. Unhook the plugin's callback, or filter later, to use another template (not supported). |
| `wp_enqueue_scripts` | Loads the stylesheet and the inline color properties, on the selected page only |
| `wp_head` (priority 5) | Prints robots, description, Open Graph, Twitter Card and JSON-LD |
| `wp_footer` | Prints the SVG sprite of the social icons |
| `document_title_parts` | Sets the page title from the profile name |
| `admin_bar_menu` | Adds "Edit Gulo Link-in-Bio" for users with the capability, on the selected page |
| `plugin_action_links_<plugin>` | Adds "Settings" on the Plugins screen |
| `option_page_capability_<group>` | Lets Editors save the settings (checks `guloli_manage_settings`) |
| `update_option_guloli_settings` | Clears the page cache after saving |
| `jetpack_enable_open_graph` | Returns `false` on the selected page |
| `wpseo_title`, `wpseo_opengraph_type`, `wpseo_opengraph_title`, `wpseo_robots`, `wpseo_metadesc`, `wpseo_opengraph_desc`, `wpseo_add_opengraph_additional_images`, `wpseo_twitter_card_type`, `wpseo_enhanced_slack_data`, `wpseo_breadcrumb_links` | Feed the profile into Yoast SEO, only when Yoast is active |

You can react to a settings change with the standard WordPress hooks, for example `update_option_guloli_settings` (arguments: old value, new value) or `update_option_guloli_links`.

## Customizing the look

- Use **Additional CSS** with the documented custom properties and `lib-*` classes: [Styling API](../../dev/styling.md). The properties and class names are stable.
- The plugin has no custom CSS field and no template override. Colors, background and button style are settings. Style presets (Appearance) only fill these settings in the form; nothing is stored until you save, and no extra option is saved.
- The page template ignores the page content and the theme's header, footer and sidebars. Page builders and block content on that page are not shown.

## Privacy and network access

- The plugin sets no cookies and does no tracking or analytics. (This applies to the plugin on your site, not to this documentation site, which has its own [privacy notice](../../de/datenschutz.md).)
- No request to an external host: no fonts, scripts, icons or images from a CDN. The social icons are bundled with the plugin.
- Links point to the URLs you enter. The profile image comes from your Media Library or the URL you enter; an image on another host is loaded by the visitor's browser from that host.
- Security reports: [SECURITY.md](../../../SECURITY.md). The protection measures are described in the [security model](../../dev/security-model.md).

## Troubleshooting

| Problem | What to check |
|---------|---------------|
| The page still shows the theme layout | Under **Gulo Link-in-Bio Page** select the page and save. The page must be published. Clear server and CDN caches. |
| "You do not have permission to access this page" for an Editor | The capability `guloli_manage_settings` is missing: activate the plugin again, or add the capability to the role (see above). |
| An Editor cannot change the page, colors, legal links or SEO settings | These are design and technical options. They need `guloli_manage_design`, which only Administrators have by default. Give the role the capability (see [Give a role design access](#give-a-role-design-access)). |
| Changes do not appear for visitors | A cache outside WordPress serves the old page; see [Caching](#caching). |
| Double tags in the page source | Another plugin prints Open Graph tags. Use the filter `guloli_social_meta_seo_plugin` to return `other`, or switch the tags off in the other plugin. |
| A social platform is missing | The platform is not in the catalogue. Pick **Website** or add it with the filter `guloli_social_platforms`. |
| An icon is missing or empty | The SVG has no `<path>` data (for example it uses `<circle>` or strokes). Convert it to filled paths. |
| Settings lost after reinstall | Deleting the plugin removes the options. Deactivate instead, and keep a backup (see above). |

More help: [support forum](https://wordpress.org/support/plugin/gulo-link-in-bio/) and [GitHub issues](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues).
