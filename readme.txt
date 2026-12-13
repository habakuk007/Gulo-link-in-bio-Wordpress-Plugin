=== Gulo Link-in-Bio ===
Contributors: habakuk
Tags: link in bio, linktree, bio link, instagram, landing page
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 0.4.0
Requires PHP: 7.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://trumpkin.de/donate

A self-hosted link-in-bio page for WordPress. Alternative to Linktree — assign the template to any Page. No shortcodes, no page builders.

== Description ==

**Gulo Link-in-Bio** turns a WordPress Page into a dedicated social landing page, without touching your active theme. It is a self-hosted alternative to Linktree and is ideal for social media bios, creator profiles, and landing pages that collect all your important links in one place.

This plugin is 100% free and GPL licensed, with no Pro version, no ads, and no aggressive upsells.

= How it works =

1. Install and activate the plugin.
2. Go to **Gulo Link-in-Bio** in the admin menu and configure your profile.
3. Create any WordPress Page, select it in the settings, then publish it.

The plugin serves a standalone HTML page (bypasses the active theme entirely), so your link-in-bio page looks identical no matter which theme is installed.

= Features =

* **Profile section** — circular avatar, name, and bio/tagline
* **Unlimited links** — drag to reorder, toggle active/inactive without deleting
* **Sub-headings** — add headings between links to group them into sections
* **Social icon row** — 60+ platforms (including the Fediverse) as a compact row of icons, reorderable, in three sizes and color modes
* **Theming** — gradient or solid background, custom button colors (solid or glass/frosted style), custom text color
* **SEO options** — optional noindex to keep the page out of search results
* **Legal footer** — optional Imprint and Privacy Policy links for GDPR / Impressum compliance
* **Works cleanly with Yoast SEO** — avoids duplicate meta tags
* **Cache friendly** — automatically clears WP Super Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache, and Cache Enabler after saving settings
* **Editor access** — Administrators and Editors can manage the settings via a custom capability
* **Admin bar shortcut** — logged-in users with access see an "Edit Gulo Link-in-Bio" link directly on the frontend page
* **Fully accessible** — WCAG 2.2 AA friendly with skip link, semantic landmarks, visible focus, and reduced-motion support
* **Translated** — ships with German, French, Spanish, and Ukrainian translations
* **No tracking, no ads, no Pro version** — fully free and open source (GPL-2.0-or-later)

== Installation ==

= From the WordPress Plugin Directory =

1. Go to **Plugins → Add New**.
2. Search for **Gulo Link-in-Bio**.
3. Click **Install Now**, then **Activate**.

= Manual installation =

1. Download the ZIP from the [plugin page](https://wordpress.org/plugins/gulo-link-in-bio/) or [GitHub releases](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/releases).
2. Go to **Plugins → Add New → Upload Plugin**.
3. Upload the ZIP and click **Install Now**, then **Activate**.

= First setup =

1. In the admin menu, click **Gulo Link-in-Bio**.
2. Set your **Name**, **Bio / Tagline**, and **Profile Image**.
3. Choose a **Background** (gradient or solid color) and **Button Style**.
4. Under **Gulo Link-in-Bio Page**, select the WordPress Page that should show the profile.
5. Add your **Links** (title + URL). Drag rows to reorder.
6. Click **Save Settings**.
7. Visit the selected page — it will display the Gulo Link-in-Bio layout.

== Frequently Asked Questions ==

= Does this replace my theme? =

No. The plugin only affects the single WordPress Page you designate in settings. All other pages continue to use your active theme normally. The Gulo Link-in-Bio page is served as a completely standalone HTML document.

= Can I use it on more than one page? =

Currently the plugin supports one Gulo Link-in-Bio page at a time. Select the page under **Gulo Link-in-Bio → Gulo Link-in-Bio Page** in the settings.

= Which user roles can edit the settings? =

Administrators and Editors. The plugin grants both roles the `guloli_manage_settings` capability on activation. Authors, Contributors, and Subscribers cannot access the settings.

= Does it work with Yoast SEO? =

Yes. When Yoast SEO is active, the plugin hooks into Yoast's own filters (`wpseo_title`, `wpseo_opengraph_type`, `wpseo_opengraph_title`, `wpseo_robots`) instead of emitting competing HTML tags. There are no duplicate meta tags.

= Does it work with other SEO plugins (Rank Math, AIOSEO, SEOPress, Slim SEO ...)? =

The plugin detects Rank Math, All in One SEO, SEOPress and The SEO Framework and then prints no social tags of its own. For other plugins, use the filter `guloli_social_meta_seo_plugin` and return `other`. Jetpack and Jetpack Social are switched off on the link-in-bio page automatically.

= Does it work with caching plugins? =

Yes. Whenever settings are saved, the plugin automatically purges the Gulo Link-in-Bio page from the following caches: WP Super Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache, and Cache Enabler. It also calls `clean_post_cache()` for WordPress's built-in object cache. If you use a different caching plugin, purge the page manually after saving settings.

= Does it work with Matomo / other analytics? =

Yes. The plugin calls `wp_head()` and `wp_footer()` on the page, so any tracking code that hooks into those actions (Matomo via Connect Matomo, Google Site Kit, etc.) loads normally.

= Does the page appear in search results? =

By default, yes. To exclude it, check **Exclude this page from search engines (noindex)** in the SEO section of the settings. This adds a `noindex` meta tag (and instructs Yoast SEO to do the same if installed).

= How do I add a language not included in the plugin? =

Visit [translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/](https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/), select your locale, and contribute translations. Once at least 90% of the strings are approved by a translation editor, a language pack is generated automatically and delivered to WordPress sites within 30 minutes — no action required from the plugin author.

If you want to preview translations locally before they are approved, you can use a plugin like [Loco Translate](https://wordpress.org/plugins/loco-translate/).

= How do I change fonts, button corners or spacing? =

Use WordPress' own Additional CSS (Appearance > Customize > Additional CSS, or Appearance > Editor > Styles > Additional CSS in block themes). It also loads on the link-in-bio page. Scope your rules so they only affect this page:

`body.lib-page .lib-container { --lib-font: Georgia, serif; --lib-btn-radius: 0.25rem; --lib-gap: 1.25rem; --lib-avatar-size: 80px; --lib-btn-shadow: none; }`

Available properties: `--lib-font`, `--lib-content-width`, `--lib-gap`, `--lib-avatar-size`, `--lib-name-size`, `--lib-btn-radius`, `--lib-btn-padding`, `--lib-btn-font-size`, `--lib-btn-font-weight`, `--lib-btn-shadow` and `--lib-btn-shadow-hover`. These properties and the `lib-*` class names are not renamed without a changelog note. Colors are set on the plugin's settings page.

= Where can I report a bug or request a feature? =

On [GitHub Issues](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues).

== Screenshots ==

1. The Gulo Link-in-Bio settings page — Profile and Page selection section.
2. The Appearance settings — background type, gradient/solid color pickers, and button style.
3. The Links manager — drag-to-reorder rows with active toggle and URL fields.
4. The legal and SEO settings area.
5. The live frontend profile page as seen by a visitor (desktop view, with solid buttons, imprint and privacy policy).
6. The live frontend profile page on a mobile screen (glass buttons).
7. The live frontend profile page on a mobile screen (solid buttons).
8. The Social Links settings — icon row options (position, size, color) and a sortable list of social profiles.
9. The live frontend profile page on a mobile screen with the social icon row below the profile photo.
10. The settings page with the "View page" button next to "Save Settings".

== Changelog ==

= 0.5.0 =
* Added: Social icon row. Choose from 60+ platforms (including Mastodon, Pixelfed, PeerTube, Lemmy and other Fediverse services), enter a profile URL, and reorder the icons by drag and drop. Show the row below the profile or below the links, in three sizes and three color modes (monochrome, brand, custom). The icons are bundled; nothing is loaded from an external host.
* Added: A "View page" button next to "Save Settings" opens the saved link-in-bio page in a new tab. Without a published page, a hint explains what to do instead.
* Changed: No duplicate Open Graph and Twitter Card tags when Rank Math, AIOSEO, SEOPress or The SEO Framework is active; no social tags are output when the profile is empty.
* Changed: With Rank Math, AIOSEO, SEOPress or The SEO Framework active, the link-in-bio page no longer prints its own robots, description and JSON-LD tags (no duplicates), so set "noindex" in that SEO plugin instead; the JSON-LD image URL is now absolute.
* Added: Filter `guloli_social_meta_seo_plugin` to override the detected SEO plugin for the social meta tags.
* Added: Link previews now include the profile image alt text (`og:image:alt`), and relative image URLs are made absolute.
* Added: More design tokens as CSS custom properties (`--lib-font`, `--lib-btn-radius`, `--lib-gap`, `--lib-avatar-size`, `--lib-btn-shadow` and more) with the current values as defaults. They and the `lib-*` classes are a documented styling API for WordPress' Additional CSS; no visual change.
* Changed: Jetpack and Jetpack Social no longer print their own Open Graph tags on the link-in-bio page (no duplicate, conflicting link previews).

= 0.4.0 =
* Changed: Tested up to WordPress 7.2.
* Added: Sub-headings. Add heading items between links in the Links list to structure them into sections; existing links are unchanged.
* Added: The profile image now uses the alt text from the Media Library.
* Fixed: The profile image is now shown on AMP pages (`?amp=1`).
* Fixed: Editors can now save the settings page. Before, they could open it but saving failed with a permission error.
* Fixed: The links list in the settings page no longer triggers a jQuery Migrate deprecation warning (prepares for jQuery 4).
* Changed: Updated development dependencies to fix npm audit findings; no change to plugin runtime code.

= 0.3.2 =
* Changed: Aligned the German (informal and formal), Spanish and French translations with the official WordPress.org glossaries.
* Fixed: Continuous integration now tests against the matching WordPress release instead of unreleased trunk.
* Changed: Updated development dependencies (Composer and npm); no change to plugin runtime code.

= 0.3.1 =
* Added WordPress.org packaging assets and compliance documentation for submission readiness.
* Committed `package-lock.json` and `composer.lock`, and pinned PHPUnit for reproducible installs and stable CI.
* Updated CI workflows with Subversion support before WP test bootstrap and refined deployment configuration.
* Cleaned up plugin metadata for WordPress.org review and compatibility validation.

See `changelog.txt` for older entries.

== Upgrade Notice ==

= 0.3.0 =
Pre-final version; not yet stable. Please uninstall completely and reinstall.
