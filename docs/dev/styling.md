# Styling API: CSS custom properties and Additional CSS

The stylesheet `assets/css/frontend.css` is a public styling API. Site owners can change the look of the link-in-bio page without a code editor, using the WordPress *Additional CSS* feature.

## Why Additional CSS works

The page template calls `wp_head()`, so the Additional CSS of the site loads on the link-in-bio page, after the plugin stylesheet:

- Classic themes: **Appearance > Customize > Additional CSS**.
- Block themes: **Appearance > Editor > Styles > Additional CSS** (the three dots menu).

The plugin has no custom CSS field of its own. It would need the `edit_css` capability and sanitizing, and it would duplicate Additional CSS.

## Scoped example

Scope every rule with `body.lib-page .lib-container`. This is more specific than the plugin rules and cannot affect other pages of the site.

```css
body.lib-page .lib-container {
  --lib-font: Georgia, serif;
  --lib-btn-radius: 0.25rem;
  --lib-gap: 1.25rem;
  --lib-avatar-size: 80px;
  --lib-btn-shadow: none;
}
```

## Custom properties

The properties below are set on `.lib-container`, except `--lib-social-size`. The defaults give the built-in design, so no property has to be set.

| Property | Default | Effect |
|----------|---------|--------|
| `--lib-font` | system font stack | Font family of the whole page |
| `--lib-content-width` | `480px` | Maximum width of profile, links and social icons |
| `--lib-gap` | `0.75rem` | Space between links |
| `--lib-avatar-size` | `96px` (`120px` from 640px viewport width) | Width and height of the profile image |
| `--lib-name-size` | `clamp(1.25rem, 4vw, 1.75rem)` | Font size of the profile name |
| `--lib-btn-radius` | `1rem` | Corner radius of link buttons |
| `--lib-btn-padding` | `1rem 1.25rem` | Padding of link buttons |
| `--lib-btn-font-size` | `1rem` | Font size of link buttons |
| `--lib-btn-font-weight` | `600` | Font weight of link buttons |
| `--lib-btn-shadow` | `0 2px 12px rgba(0 0 0 / 0.15)` | Shadow of solid link buttons at rest |
| `--lib-btn-shadow-hover` | `0 8px 24px rgba(0 0 0 / 0.25)` | Shadow of solid link buttons on hover |
| `--lib-social-size` | `28px` (`20px` small, `36px` large) | Icon size of the social row; set it on `.lib-social` |

The glass button style (`lib-btn-glass`) has its own shadows with an inner highlight, so the two shadow properties do not change it.

The colors from the settings page are also custom properties: `--lib-bg`, `--lib-btn-bg`, `--lib-btn-color` and `--lib-text-color`. They are written by the plugin from the saved settings, so change them on the settings page rather than in CSS.

## Class names

The `lib-*` classes are part of the API too: `lib-page`, `lib-container`, `lib-profile`, `lib-avatar`, `lib-avatar-link`, `lib-heading-description`, `lib-heading-item-text`, `lib-name`, `lib-bio`, `lib-links`, `lib-links-list`, `lib-link-item`, `lib-link-btn`, `lib-link-title`, `lib-heading`, `lib-social`, `lib-footer` and the variants `lib-btn-glass`, `lib-social-sm`, `lib-social-lg`, `lib-desc-left`.

## Stability

Custom properties and `lib-*` class names are not renamed or removed without a note in the changelog of `readme.txt`. New properties may be added in any release.

## Accessibility guarantees

The following does not depend on the custom properties above, so an override cannot remove it:

- `prefers-reduced-motion: reduce` switches off animations and `transform` effects.

Keep sufficient color contrast when you change colors, keep link buttons at least 24 by 24 CSS pixels (WCAG 2.5.8) when you change `--lib-btn-radius`, `--lib-btn-padding` or `--lib-btn-font-size`, and keep the skip link visible on focus. Monochrome social icons are drawn in `--lib-text-color`, and the `:focus-visible` rings of link buttons and social icons are a 3px outline in it, which is readable on the page background by design; when you change `--lib-text-color` or override the rings, keep at least 3:1 contrast against the background.
