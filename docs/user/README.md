# User documentation

End-user guide for Gulo Link-in-Bio. English is the base and the fallback language.

| Language | Guide |
|----------|-------|
| English | [en/README.md](en/README.md) |
| Deutsch (du) | [de/README.md](de/README.md) |
| Français | [fr/README.md](fr/README.md) |
| Español | [es/README.md](es/README.md) |
| Українська | [uk/README.md](uk/README.md) |
| 简体中文 | [zh-cn/README.md](zh-cn/README.md) |
| 繁體中文 | [zh-tw/README.md](zh-tw/README.md) |

The guides are plain Markdown, one folder per language, and are not shipped in the WordPress.org release (`docs/` is in `.distignore`). Every page starts with the same language switcher line.

## Publishing on GitHub Pages

The guides are published as a static site at `https://habakuk007.github.io/Gulo-link-in-bio-Wordpress-Plugin/`. No separate site repository is needed: the workflow `.github/workflows/docs-pages.yml` builds `docs/` with [Zensical](https://zensical.org/) (`zensical.toml`) and deploys it with GitHub Pages. The root of the site shows the docs of the latest release; `/next/` shows the unreleased docs of the `develop` branch, with a banner, and a version selector switches between them. The site has a sidebar, search, a table of contents and a light and dark mode, and no external fonts or CDNs. It uses cookieless, self-hosted Matomo statistics; see the [privacy notice](../de/datenschutz.md) (German).

One-time setup by the maintainer: **Settings → Pages → Build and deployment → Source: GitHub Actions**. To build locally: `pip install -r requirements-docs.txt` and `bash .github/scripts/build-docs.sh _site` (`_site` is generated; do not commit it); `zensical serve` starts a preview with live reload. Details: [Release process](../dev/release.md#documentation).

## Contributing a language or a fix

1. Copy `docs/user/en/` to `docs/user/<code>/`, using the language code of the plugin translation (`de`, `fr`, `es`, `uk`, …).
2. Translate the text. Keep the headings in the same order, so anchors and the structure match English. Use the **exact wording of the plugin's own translation** (`languages/gulo-link-in-bio-<locale>.po`) for setting names, so readers find the labels on the screen.
3. Add the new language to the switcher line at the top of every guide and to the table above.
4. German uses informal "du" in `de/`; follow `.agents/instructions/translation-de.instructions.md`.
5. Run `npx markdownlint-cli2` and `node .github/scripts/check-doc-links.mjs`, then open a pull request against `develop`.

When a settings section changes in the plugin, update the English guide in the same pull request and mark the other languages as outdated in the PR description, so translators can follow.
