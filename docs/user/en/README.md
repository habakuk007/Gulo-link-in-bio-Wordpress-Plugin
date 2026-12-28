# Gulo Link-in-Bio: user guide

[English](../en/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Українська](../uk/README.md) · [简体中文](../zh-cn/README.md) · [繁體中文](../zh-tw/README.md)

Gulo Link-in-Bio turns one WordPress page into a link-in-bio page: your photo, a short text, a list of buttons and a row of social icons. It is free, the plugin does no tracking and loads nothing from external hosts.

## Contents

- [Getting started](#getting-started)
- [Who can change what](#who-can-change-what)
- [Profile](#profile)
- [Appearance](#appearance)
- [Links and headings](#links-and-headings)
- [Blog posts](#blog-posts)
- [Social links](#social-links)
- [Legal links](#legal-links)
- [SEO](#seo)
- [Caching, SEO plugins and translations](#caching-seo-plugins-and-translations)
- [For administrators](#for-administrators)
- [FAQ and support](#faq-and-support)

## Getting started

1. Install the plugin: in WordPress go to **Plugins → Add New**, search for "Gulo Link-in-Bio", then click **Install Now** and **Activate**. For a manual install, upload the ZIP under **Plugins → Add New → Upload Plugin**.
2. Create a page: **Pages → Add New**, give it a title (for example "Links") and publish it. The page content is ignored; the plugin shows its own layout.
3. Open **Gulo Link-in-Bio** in the admin menu. Administrators and Editors can open it; what each role can change is described in [Who can change what](#who-can-change-what). The **Documentation** link at the top of the page opens this guide.
4. In the section **Gulo Link-in-Bio Page**, choose your page under **Page**. Only Administrators see this field as an input; Editors see the selected page in a read-only summary.
5. Fill in the other sections (see below) and click **Save Settings**.
6. Click **View page** to see the result. The page must be published.

The selected page replaces the theme layout. Only one page can be a link-in-bio page at a time.

## Who can change what

The settings page has two levels of access:

| Role | What the role can do |
|------|----------------------|
| Administrator | Everything: all sections described in this guide. |
| Editor | Edit the content: **Name**, **Bio / Tagline**, **Profile Image URL**, the list of **Links**, and the social icons (switch the row on or off and manage **Your social links**). Below the content, Editors see a closed section **Design & technical settings (managed by administrators)**. Opening it shows a small preview of the page and the current values as plain text, grouped like the Administrator's sections. Only values that apply are listed: with an image background, for example, the picture, its overlay and the fallback color instead of the gradient colors. There is nothing to edit. Editors can save and use **View page** as usual. |

Only Administrators can change the design and technical settings: the **Page** selection, **Profile Type**, everything under **Appearance**, **Open links in a new tab**, the social icon position, size, style, color and new-tab option, the **Legal** URLs, **noindex**, and **Clean mode**. The sections for Administrators only are marked below. When an Editor saves, these values stay exactly as an Administrator set them.

If an Editor needs to change a design setting, ask an Administrator, or see the [administrator guide](../../admin/en/README.md#who-can-change-the-settings) to give the role design access.

Editors see the content sections and, at the bottom, the closed section **Design & technical settings (managed by administrators)**.

![Editor view of the settings page: the content sections, the social links list and the closed Design & technical settings section above the Save Settings and View page buttons](../images/settings-editor.png)

## Profile

*Editors can change the name, bio and image. **Profile Type** is for Administrators only.*

| Setting | What it does |
|---------|--------------|
| Profile Type | **Person** or **Organization** (club, church, company, band …). Search engines and social networks use this to describe the page. |
| Name | Shown as the main heading. |
| Bio / Tagline | A short text below the name. |
| Profile Image URL | Click **Select Image** to pick a picture from the Media Library, or **Remove** to clear it. Set the alt text in the Media Library; the page uses it as the image description. |

![Profile settings: the page selection and the profile fields name, bio and image](../images/settings-profile.png)

## Appearance

*Administrators only.*

| Setting | What it does |
|---------|--------------|
| Background | **Gradient** (two colors, set under Gradient Start and Gradient End), **Solid color** (Background Color) or **Image** (a picture from the Media Library, see below). |
| Profile Text Color | Color of the name and bio. Choose one that has enough contrast with the background. |
| Button Style | **Solid** or **Glass (frosted)**. |
| Button Colors | Button Background and Button Text. |

![Appearance settings with the Image background selected: Select Background Image, a preview and the overlay note, followed by text color, button style and button colors](../images/settings-appearance.png)

**Style presets:** at the top of Appearance, click **Dark**, **Light**, **Minimal**, **Colorful** or **Glass** to fill in the background, text and button settings in one step. A preset only fills in the fields below; it does not save anything. Check the result, change any value you like, and click **Save Settings** to keep it. A preset sets a gradient or solid background, so it replaces an Image background selection in the form; the picture you chose stays available and returns when you select **Image** again. All presets keep a text contrast of at least 4.5:1.

![Appearance settings with the Style presets Dark, Light, Minimal, Colorful and Glass, the Colorful preset applied with its confirmation message, followed by the filled-in background, text color, button style and button colors](../images/settings-presets.png)

**Image** background: click **Select Background Image** to pick a picture from the Media Library, or **Remove** to clear it. The plugin adds a dark or light overlay on top of the picture so that the profile text stays readable; you do not set the overlay yourself. The **Background Color** field stays visible below the picture: it shows while the picture loads and replaces it if the picture is missing or no longer valid. If your Profile Text Color is a mid-tone, no overlay can keep it readable on every picture and the settings page shows a warning; choose a lighter or darker text color then.

Tip: keep a text contrast of at least 4.5:1 so everyone can read the page. For more design changes see the [Styling API](../../dev/styling.md).

## Links and headings

*Editors and Administrators. **Open links in a new tab** is for Administrators only.*

The **Links** section holds the buttons of your page.

- **Add Link** adds a row with a title and a URL.
- **Add Heading** adds a text divider that groups links. A heading is only shown when a visible link follows it.
- Drag a row (or use the drag handle) to reorder it.
- Use the up and down arrow buttons of a row as a keyboard- and screen-reader-friendly alternative to dragging.
- Uncheck **Active** to hide a link or heading without deleting it.
- **Remove** deletes a row after a confirmation.
- **Open links in a new tab** controls how the buttons open. Links that open in a new tab are announced as such to screen readers.

![Links settings: the list of link buttons with Add Link and Add Heading](../images/settings-links.png)

## Blog posts

*Editors can turn the section on or off and set the number of posts and the heading. **Open blog post links in a new tab** is for Administrators only.*

The **Blog Posts** section shows your latest blog posts as link buttons below your links. New posts appear automatically.

| Setting | What it does |
|---------|--------------|
| Blog section | Show or hide the latest blog posts. |
| Number of posts | From 1 to 20. The newest posts come first. |
| Section heading | The heading above the posts. Leave it empty to use "Blog". |
| Post links | Open the post links in a new tab (Administrators only). |

![Blog Posts settings: switch, number of posts, section heading and new-tab option](../images/settings-blog.png)

## Social links

*Editors can turn the icon row on or off and manage the list of social links. Position, icon size, icon style, icon color and the new-tab option are for Administrators only.*

The **Social Links** section shows your profiles as a compact row of icons. Only platforms with a URL are shown.

| Setting | What it does |
|---------|--------------|
| Social icons | Turn the icon row on or off. |
| Position | **Below profile photo** or **Below main links**. |
| Icon size | Small, Medium or Large. |
| Icon color | **Monochrome (matches the text color)**, **Brand colors** or **Custom color**. |
| Links | Open the icons in a new tab or in the same tab. |

![Social Links settings: icon row options and the list of social links](../images/settings-social.png)

Under **Add a platform** pick a platform, then enter its profile URL in the list **Your social links**. Drag rows or use the move buttons to set the order. Uncheck **Show** to hide an icon without deleting it. Rows without a URL are not saved. All icons are bundled with the plugin; see [Social icons](../../dev/social-icons.md) for the sources.

## Legal links

*Administrators only.*

Under **Legal** you can enter the URL of your imprint (Impressum) and of your privacy policy. They appear in the page footer above "Powered by". Leave a field empty to hide the link. In some countries, for example Germany, an imprint is required by law; ask a legal professional what applies to you.

## SEO

*Administrators only.*

![Legal and SEO settings with the Save Settings and View page buttons](../images/settings-legal-seo.png)

By default the page can appear in search results, and the plugin adds title, description and social preview tags (Open Graph and Twitter Card). To keep the page out of Google and Bing, check **Exclude this page from search engines (noindex)** under **SEO**.

Under **Performance**, **Clean mode** stops other plugins' and the theme's styles and scripts from loading on this page; only this plugin's files and the admin bar stay. Turn it off if analytics or a consent tool stops working. It is off by default.

## Caching, SEO plugins and translations

- **Caching plugins:** when you save, the plugin clears the page from WP Super Cache, WP Rocket, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache and Cache Enabler. With another caching plugin, clear the cache for the page by hand after saving.
- **Yoast SEO:** the plugin uses Yoast's own filters, so there are no duplicate tags. A title, description or social image set in Yoast for the page wins.
- **Other SEO plugins** (Rank Math, AIOSEO, SEOPress, The SEO Framework): the plugin does not print its own robots, description and structured data then. Set "noindex" in that plugin instead.
- **Translations:** the plugin is available in English, German (informal and formal), French, Spanish, Ukrainian and Chinese (Simplified and Traditional). It follows the site language under **Settings → General**. Help with translating at [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/gulo-link-in-bio/).

## For administrators

Roles and capability, stored data, backup, caching, SEO plugin handling and filters such as `guloli_social_platforms`, `guloli_social_meta_seo_plugin` and `guloli_design_roles` are in the [administrator guide](../../admin/en/README.md).

## FAQ and support

**Does it replace my theme?** Only on the one selected page. All other pages keep your theme.

**Does it use cookies?** No. It sets no cookies and loads no fonts, scripts or images from other hosts.

**Is it free?** Yes, with no paid version. You can support the development with the donation link in the settings.

**What happens when I uninstall it?** Deactivating keeps your settings. Deleting the plugin removes the saved settings and the permissions that the plugin granted to Administrators and Editors. Your pages and uploaded images stay.

**Where do I get help?** Ask in the [support forum](https://wordpress.org/support/plugin/gulo-link-in-bio/). Report bugs and wishes as [issues on GitHub](https://github.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/issues). Report security problems privately as described in [SECURITY.md](../../../SECURITY.md).
