=== Gulo Link-in-Bio ===
Contributors: habakuk
Tags: link in bio, linktree, bio link, instagram, landing page
Requires at least: 6.0
Tested up to: 7.2
Stable tag: 1.0.1
Requires PHP: 7.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://trumpkin.de/donate

A self-hosted link-in-bio page for WordPress: your domain, no subscription, no third-party tracking. Assign the template to any Page. No shortcodes.

== Description ==

**Your link in bio belongs to you:** your domain, no subscription, and all the traffic stays with you.

**Gulo Link-in-Bio** turns a WordPress Page into a dedicated social landing page, without touching your active theme. It is a self-hosted alternative to Linktree and is ideal for social media bios, creator profiles, and landing pages that collect all your important links in one place.

**No account. No subscription. No third-party tracking.** This plugin is 100% free and GPL licensed, with no Pro version, no ads, and no aggressive upsells.

**Documentation:** step-by-step guides for editors and administrators in English, German, French, Spanish and Ukrainian are at [habakuk007.github.io/Gulo-link-in-bio-Wordpress-Plugin](https://habakuk007.github.io/Gulo-link-in-bio-Wordpress-Plugin/). The plugin only links to this site; it never contacts it.

= Why Gulo instead of Linktree? =

* **Cost** — free, with no paid tier. Every feature is included and the number of links is not limited.
* **Privacy** — no account to create, no cookies, and nothing is loaded from an external host: the icons and styles are bundled with the plugin.
* **Your own domain** — the page lives on your WordPress site, under your address, with your own SEO and analytics tools.
* **No limits** — unlimited links, sub-headings, 60+ social icons and your own colors.

= How it works =

1. Install and activate the plugin.
2. Go to **Gulo Link-in-Bio** in the admin menu and configure your profile.
3. Create any WordPress Page, select it in the settings, then publish it.

The plugin serves a standalone HTML page (bypasses the active theme entirely), so your link-in-bio page looks identical no matter which theme is installed.

= Features =

* **Profile section** — circular avatar, name, and bio/tagline
* **Unlimited links** — drag to reorder, toggle active/inactive without deleting
* **Sub-headings** — add headings between links to group them into sections
* **Latest blog posts** — optionally list your newest posts as link buttons, updated automatically
* **Social icon row** — 60+ platforms (including the Fediverse) as a compact row of icons, reorderable, in three sizes and color modes
* **Theming** — five one-click style presets, gradient or solid background, custom button colors (solid or glass/frosted style), custom text color
* **SEO options** — optional noindex to keep the page out of search results
* **Legal footer** — optional links to your Imprint and Privacy Policy in the page footer
* **Works cleanly with Yoast SEO** — avoids duplicate meta tags
* **Cache friendly** — purges the page from popular caching plugins when you save
* **Editor access** — Editors can manage the profile and links; design and technical settings stay with Administrators (two custom capabilities)
* **Fully accessible** — WCAG 2.2 AA friendly with skip link, semantic landmarks, visible focus, and reduced-motion support
* **Translated** — ships with German, French, Spanish, and Ukrainian translations
* **No third-party tracking, no ads, no Pro version** — fully free and open source (GPL-2.0-or-later)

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

Administrators and Editors can open the settings page. Both roles hold the `guloli_manage_settings` capability and can edit the content (profile name, bio and image, links, social links, blog section). Design and technical settings need the `guloli_manage_design` capability, which only Administrators hold by default; Editors see them as a read-only summary. Authors, Contributors, and Subscribers cannot access the settings.

= Does it work with Yoast SEO? =

Yes. When Yoast SEO is active, the plugin hooks into Yoast's own filters (title, description, Open Graph and Twitter tags, robots) instead of emitting competing HTML tags. There are no duplicate meta tags, and an SEO title, description or social image you set for the page in Yoast wins. Without a social or featured image on the page, the profile image is used instead of Yoast's site-wide default image.

= Does it work with other SEO plugins (Rank Math, AIOSEO, SEOPress, Slim SEO ...)? =

Yes for Rank Math, All in One SEO, SEOPress and The SEO Framework. The plugin prints no social tags of its own there; it hands the profile name, bio and image (and noindex, if set) to the plugin's own filters, so each tag appears once and describes the profile instead of the WordPress page. The profile values replace the page's own title, description and image on this page. For other plugins, use the filter `guloli_social_meta_seo_plugin` and return `other` to stop the plugin printing social tags (return an empty string to stop the hand-over to the four plugins above). Jetpack and Jetpack Social are switched off on the link-in-bio page automatically.

= Does it work with caching plugins? =

Yes. Whenever settings are saved, the plugin automatically purges the Gulo Link-in-Bio page from the following caches: WP Super Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache, and Cache Enabler. It also calls `clean_post_cache()` for WordPress's built-in object cache. If you use a different caching plugin, purge the page manually after saving settings.

= Does it work with Matomo / other analytics? =

Yes. The plugin calls `wp_head()` and `wp_footer()` on the page, so any tracking code that hooks into those actions (Matomo via Connect Matomo, Google Site Kit, etc.) loads normally.

= Is it really free? =

Yes. The plugin is 100% free and licensed under GPL-2.0-or-later. There is no Pro version, no paid tier and no ads, and no feature is locked. If you like it, you can support the development with the donation link on this page.

= What happens when I uninstall it? =

Deactivating the plugin keeps your settings. Deleting it under **Plugins** removes the saved settings (profile, colors, links and social icons) and the `guloli_manage_settings` and `guloli_manage_design` capabilities from all roles. Images you uploaded stay in your Media Library, and the WordPress Page you created is not deleted.

= Does it use cookies? =

No. The plugin sets no cookies and loads nothing from another site on the link-in-bio page: no CDN, no external fonts, and the icons are bundled. Your web server may still write its usual access logs; that is outside the plugin's control. Cookies set by other plugins that run on the page, such as an analytics plugin, are not affected.

= Does the page appear in search results? =

By default, yes. To exclude it, check **Exclude this page from search engines (noindex)** in the SEO section of the settings. This adds a `noindex` meta tag (and instructs Yoast SEO to do the same if installed).

= How do I change fonts, button corners or spacing? =

Use WordPress' own Additional CSS (Appearance > Customize > Additional CSS, or Appearance > Editor > Styles > Additional CSS in block themes). It also loads on the link-in-bio page. Scope your rules so they only affect this page:

`body.lib-page .lib-container { --lib-font: Georgia, serif; --lib-btn-radius: 0.25rem; --lib-gap: 1.25rem; --lib-avatar-size: 80px; --lib-btn-shadow: none; }`

Available properties: `--lib-font`, `--lib-content-width`, `--lib-gap`, `--lib-avatar-size`, `--lib-name-size`, `--lib-btn-radius`, `--lib-btn-padding`, `--lib-btn-font-size`, `--lib-btn-font-weight`, `--lib-btn-shadow` and `--lib-btn-shadow-hover`. These properties and the `lib-*` class names are not renamed without a changelog note. Colors are set on the plugin's settings page.

= Where is the documentation? =

In the [user and administrator guides](https://habakuk007.github.io/Gulo-link-in-bio-Wordpress-Plugin/) (English, German, French, Spanish, Ukrainian). The settings page has a "Documentation" link to the guide in your language. The plugin does not load anything from that site.

= Where can I report a bug or request a feature? =

On [GitHub Issues](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues).

== Screenshots ==

1. The Gulo Link-in-Bio settings page — Documentation link, Page selection and Profile section.
2. The Appearance settings — one-click style presets (Dark, Light, Minimal, Colorful, Glass), background type (gradient, solid color or Media Library image), and button style and colors.
3. The Links manager with active toggles, URL fields and move up/down buttons, followed by the Blog Posts section.
4. The Legal and SEO settings, including the Performance "Clean mode" option, with the Save Settings and View page buttons.
5. The live frontend profile page as seen by a visitor (desktop view, with solid buttons, imprint and privacy policy).
6. The live frontend profile page on a mobile screen (glass buttons).
7. The live frontend profile page on a mobile screen (solid buttons).
8. The Social Links settings — icon row options (position, size, color) and a sortable list of social profiles.
9. The live frontend profile page on a mobile screen with the social icon row below the profile photo.
10. The settings page as an Editor sees it: profile and links can be edited, design and technical settings are managed by administrators.
11. The live frontend profile page on a mobile screen with the social icon row and the Blog section showing the latest posts.

== Changelog ==

= 1.1.0 =
* Added: The profile image (logo) can link to your homepage or a custom URL (Profile section, "Logo link"). The link opens in the same tab; default is no link.
* Added: Optional short description under a heading in the link list. Administrators can align it centered or left (Appearance).
* Added: Developers can give more roles the `guloli_manage_design` capability with the `guloli_design_roles` filter.
* Fixed: The settings page now confirms a save with the "Settings saved" notice.

= 1.0.1 =
* Changed: Monochrome social icons use the profile text color instead of the button color, so they stay visible on light backgrounds with any button style; the setting is now called "Monochrome (matches the text color)". A "Custom color" setting without a saved color also falls back to the text color.
* Fixed: With Yoast SEO, the shared link preview (`og:description`) showed the text of the page itself (the placeholder) instead of the profile bio. The bio is now used unless a social or meta description is set for the page in Yoast. Yoast's reading-time label is no longer shown, and the breadcrumb names the page after the profile.
* Fixed: Focus rings of link buttons and social icons use the profile text color, so they stay visible on light backgrounds (also in Windows high-contrast mode).
* Fixed: The social icon row has space to the links next to it.
* Fixed: Screen-reader labels of link buttons no longer contain stray whitespace.
* Fixed: With an image background, the Background Color field stays visible. That color shows while the picture loads and replaces a missing picture, but could only be changed by switching to Solid color.
* Fixed: `rel="me"` and the structured-data `sameAs` list only cover profiles, not WhatsApp, Telegram, Discord, Signal or Slack links, e-mail or feeds. Platforms added with the `guloli_social_platforms` filter can set `rel_me`.
* Improved: The read-only design summary for Editors starts with a small preview of the page and groups the values like the Administrator's sections. It only lists values that apply: with an image background, the picture as a thumbnail, its overlay and the fallback background color instead of the gradient colors; the custom icon color only with the custom icon style.

= 1.0.0 =
* Added: Editors and Administrators now have separate roles in the settings page. Editors manage the content (profile name, bio and image, links, social links, the Blog section); design and technical settings need the new `guloli_manage_design` capability, granted to Administrators only. Editors see those settings as a read-only summary.
* Added: One-click style presets (Dark, Light, Minimal, Colorful, Glass) in Appearance. A preset fills in the background, text and button settings so you can tweak them or save as is; nothing is saved until you click Save Settings. All presets meet WCAG AA contrast. Needs the `guloli_manage_design` capability.
* Added: Background image from the Media Library (Appearance > Background > Image). An overlay is added automatically so the profile text stays readable; it is chosen from the profile text color to reach WCAG AA contrast. Small screens get the large image size, wide screens the full size. Needs the `guloli_manage_design` capability; existing pages are unchanged.
* Added: Optional Blog section. Show your latest blog posts (1-20, newest first) as link buttons below your links, with your own section heading. Posts are cached for 5 minutes per language (locale, plus the Polylang or WPML language when active) and the cache is cleared for all languages when a post is saved or deleted. Editors can switch the section on and set the count and heading; the option to open post links in a new tab needs the `guloli_manage_design` capability.
* Added: Optional "Clean mode" (Settings > SEO > Performance). It stops other plugins' and the theme's styles and scripts from loading on the link-in-bio page. Off by default; the admin bar stays, and developers can keep more handles with the `guloli_clean_mode_keep_handles` filter.
* Added: Move up / move down buttons for links and headings in the settings page, as a keyboard- and screen-reader-friendly alternative to drag and drop (WCAG 2.5.7). The new position is announced to screen readers.
* Added: Setting for the profile type (person or organization): it selects the schema.org type in the structured data (Person or Organization) and the `og:type`, and an option to open link buttons in the same tab instead of a new tab (new tab stays the default for existing pages).
* Added: With Rank Math, AIOSEO, SEOPress or The SEO Framework active, the profile name, bio and image (and the noindex setting) are passed to the SEO plugin's own filters for title, description and social tags.
* Added: "Documentation" link on the settings page and in the readme, pointing to the user guide in your language (English, German, French, Spanish, Ukrainian). It is a plain link; the plugin makes no request to the documentation site.
* Added: User and administrator guides in five languages, published at https://habakuk007.github.io/Gulo-link-in-bio-Wordpress-Plugin/.
* Changed: Complete Spanish, French and Ukrainian translations, and updated German (informal and formal) translations.
* Changed: Link previews and head tags: one viewport tag with block themes, no repeated site name in the page title and no override of a custom Yoast title, no duplicate `og:image` or description when the Yoast fields of the page are set, and the summary Twitter card for the square profile image. The structured data now lists your social links as `sameAs`.
* Changed: The link-in-bio content is wrapped in a `main` landmark, the profile image is served in a fitting size, and the minimum font sizes are larger (accessibility).
* Changed: With Rank Math, AIOSEO, SEOPress or The SEO Framework active, the noindex setting is passed to that SEO plugin, so you no longer have to set noindex there yourself.
* Fixed: Social icons that open in a new tab keep `rel="me"`, and the generic social platform names are translatable.
* Fixed: The capabilities `guloli_manage_settings` and `guloli_manage_design` were also saved to the user profile of the Administrator who first opened the admin after an update, so they stayed after the user was demoted, the plugin deactivated or deleted. They are now kept in the roles only, and leftover entries are removed once on update (administrator request), on deactivation and on uninstall. The update cleanup removes `guloli_manage_design` from every user that holds it directly, so grant it to a role instead of a single user; `guloli_manage_settings` is only removed from administrators and editors, so a user with another role who got it directly keeps it.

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

See `changelog.txt` for older entries.

== Upgrade Notice ==

= 1.0.0 =
Editors can no longer change design and technical settings; only Administrators hold the new `guloli_manage_design` capability. Grant it to other roles with a role-editor plugin if needed.

= 0.5.0 =
Adds a social icon row. With Rank Math, AIOSEO, SEOPress or The SEO Framework, set noindex in that SEO plugin instead of in Gulo Link-in-Bio.
