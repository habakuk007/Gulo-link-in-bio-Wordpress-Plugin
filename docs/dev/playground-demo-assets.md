# Playground demo assets

The Playground demo blueprints (see [release.md](release.md)) show a profile image and a social icon row.

## Profile image

| File | Source | Licence |
|------|--------|---------|
| [`playground/demo-avatar.png`](playground/demo-avatar.png) | Drawn for this plugin (generated gradient with a head-and-shoulders silhouette); shows no real person | CC0 1.0 Universal |

The blueprints download it with `download_url()` from `https://raw.githubusercontent.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/develop/docs/dev/playground/demo-avatar.png`, import it into the Media Library and set the alt text on the attachment. `features.networking` must stay `true` for that. If the download fails, the demo still loads, just without the image. The file lives in `docs/`, so it is neither part of the release ZIP nor deployed to the SVN assets.

If the file is renamed or moved, update the URL in all three blueprints; `check-blueprints.mjs` fails when the file does not exist.

## Social links

All handles are placeholders (`example.social`, `alex.example.com`, `example.com`); no real accounts are used. The platform ids must exist in `includes/social-platforms.php`, which the check script verifies.
