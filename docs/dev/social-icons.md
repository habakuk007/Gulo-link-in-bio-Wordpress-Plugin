# Social icons: sources and licenses

The social icon row uses bundled SVG files in `assets/images/si/`. Nothing is loaded from an external host. The license notes below are also shipped in `assets/images/si/LICENSE.txt`, because the Funkwhale icon requires attribution.

| Icons | Source | License |
|-------|--------|---------|
| Most platforms | [Simple Icons](https://simpleicons.org/) 16.40.0 | CC0 1.0 Universal |
| Twitter | Simple Icons 11.0.0, the last release that includes the Twitter bird | CC0 1.0 Universal |
| LinkedIn, Slack, Amazon, CodePen | Simple Icons 13.21.0, the last release that includes them | CC0 1.0 Universal |
| Friendica | Redrawn in one color from the [Friendica logo on Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Friendica_Logo.svg) | Public domain |
| Funkwhale | Icon by Francis Gading, [Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Funkwhale_icon.svg), colors removed | CC BY-SA 4.0 |
| E-mail, Website | Drawn for this plugin | CC0 1.0 Universal |

Brand names and logos belong to their respective owners.

## Platforms without a logo

Beehiiv, Hubzilla and BookWyrm have no bundled logo yet and show the generic `website` icon. No suitable free source was found; official brand kits or project repositories would be the places to look.

## Adding or changing an icon

- Put a single-color SVG in `assets/images/si/<icon>.svg` and set `icon` in `includes/social-platforms.php`.
- The sprite builder copies only `<path>` elements (with `fill-rule="evenodd"`) and a plain four-number `viewBox`; strokes, transforms, gradients and other shapes are ignored, so convert them to filled paths first.
- Record the source and license in `assets/images/si/LICENSE.txt` and in the table above.
- Check that a CC BY-SA icon is acceptable for a GPL plugin before releasing.
