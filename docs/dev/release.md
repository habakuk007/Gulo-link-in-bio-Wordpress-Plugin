# Release process

This page describes how a version gets from a branch to WordPress.org. The step-by-step checklist for the person who releases is the `/wp-release` skill ([.agents/skills/wp-release/SKILL.md](../../.agents/skills/wp-release/SKILL.md)); this page explains the process behind it.

## Branches

| Branch | Role |
|--------|------|
| `main` | The released state, what is on WordPress.org. Version tags are created on `main` |
| `develop` | Integration branch for further development. Pull requests go against it |
| `feature/<issue>-<topic>`, `fix/<issue>-<topic>`, `chore/<issue>-<topic>`, `docs/<issue>-<topic>` | Short-lived work branches |
| `release/X.Y.Z` | Cut from `develop`: version bump and changelog. Its pull request goes into `main` |

Urgent security fixes may go to `main` first (branch `hotfix/*`) and are merged back into `develop` the same way as after a release (step 5). See [CONTRIBUTING.md](../../CONTRIBUTING.md) for the workflow.

## Release

1. **Prepare on `develop`:** all changes for the release are merged and CI is green. Run the Plugin Check including the runtime checks, and run `/wp-security-review` on the release diff.
2. **Release branch:** cut `release/X.Y.Z` from `develop`. `develop` can keep receiving changes for the next release; they do not ship. Set `Version:` and `GULOLI_VERSION` in `gulo-link-in-bio.php` and `Stable tag:` in `readme.txt` (all identical), update `Tested up to`, and add the changelog entry (and an Upgrade Notice only for breaking changes). Follow [.agents/instructions/readme-txt.instructions.md](../../.agents/instructions/readme-txt.instructions.md).
3. **Release pull request:** `release/X.Y.Z` into `main`. Open it with `bash .agents/skills/gh-bot/gh-bot.sh pr release/X.Y.Z "Release X.Y.Z" --body-file <path>` (as the bot, so the developer can approve). CI must pass, including the job "Release files" that builds the file set and the ZIP.
4. **Tag:** create the tag (`X.Y.Z`) on the merge commit on `main` and push it.
5. **Back-merge:** open a pull request from `main` into `develop` (`gh-bot.sh pr main "Merge main back into develop (X.Y.Z)"`) so `develop` gets the version bump and changelog. Use a merge commit, not squash, so `main` stays an ancestor of `develop`. Open it right after the tag, with no other commits on `main` in between, and before the next release branch is cut.

## What the tag starts

| Workflow | What it does |
|----------|--------------|
| `.github/workflows/deploy.yml` | Deploys to the WordPress.org SVN with the 10up action. The job waits for the approval of the environment `Deploy`, which holds the SVN secrets. **Pushing to SVN makes the release live** for all users with their next update check |
| `.github/workflows/release-zip.yml` | Builds `gulo-link-in-bio-X.Y.Z.zip` and attaches it to the GitHub release, then starts the docs site build (`docs-pages.yml`, see [Documentation](#documentation)). It needs no approval and never touches the SVN. The tagged commit must be contained in `main` |

`.github/workflows/plugin-check.yml` runs the WordPress.org Plugin Check on the release file set for every pull request.

## What is shipped

The package contains the plugin code, `includes/`, `templates/`, `assets/`, `languages/` (`.po` and `.mo`), `readme.txt`, `changelog.txt` and `LICENSE`. Everything in `.distignore` is excluded: tests, tooling, AI and editor files, `.github`, `docs/`, `README.md`, `CONTRIBUTING.md`, `SECURITY.md`, the readme translations and the `.pot` template. CI checks the file set on every pull request (`.github/scripts/build-release.sh`; it needs `rsync`, `unzip` and `zip` or Python, on Windows use WSL). Screenshots, banner and icon come from `.wordpress-org/` and go to the SVN `assets/` folder, not into the plugin. For a manual upload, `composer run package` runs the same script and writes `build/gulo-link-in-bio-X.Y.Z.zip`; it packs the working tree, uncommitted changes included, and fails if the file set holds a file git does not track. Outside a git checkout it only warns, so build from a clone.

## Playground blueprint (Live Preview)

`.wordpress-org/blueprints/blueprint.json` makes the plugin page on WordPress.org show a **Live Preview** button. Like the other assets it is deployed to the SVN `assets/` folder by the deploy action and is not part of the release ZIP. It installs and activates the plugin from WordPress.org by its slug, then seeds a published page `link-in-bio-demo`, the options `guloli_settings` (with `page_id` pointing at that page) and `guloli_links` (placeholder links, one of them inactive), and opens the page as the landing page. The demo imports a profile image with alt text into the Media Library and seeds a social icon row of placeholder profiles (see [Playground demo assets](playground-demo-assets.md)); it uses only `example.com`-style links, so it holds no real person's data. The `social_*` keys are inert on a plugin version that predates the social icon row, so the same seed also works with the currently released plugin and the icon row appears with the first release that contains it. `seo_noindex` is deliberately on, and the demo defaults to PHP 8.3 (use `&php=7.4` to test the minimum). The page is selected by `page_id` in `guloli_settings`; the blueprint does not need to set `_wp_page_template`.

The directory build can be older than `develop`. To test the current code, [`docs/dev/playground/blueprint-develop.json`](playground/blueprint-develop.json) holds the same seed data but installs the plugin from the `develop` branch of the GitHub repository (`git:directory` resource). It lives in `docs/` so it is not deployed to the directory. Open them like this:

| What | URL |
|------|-----|
| Released plugin (what Live Preview shows) | `https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/develop/.wordpress-org/blueprints/blueprint.json` |
| Current `develop` code | `https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/develop/docs/dev/playground/blueprint-develop.json` |

Playground URL parameters can be added: `&url=/wp-admin/admin.php?page=gulo-link-in-bio` opens the settings page instead of the demo page, `&wp=beta` or `&wp=nightly` selects another WordPress version (for compatibility smoke tests), `&php=7.4` selects the PHP version. To test another branch, change two things: the branch name in the raw URL, and the `ref` inside `blueprint-develop.json` (it points at `develop`).

The develop blueprint also carries two extra steps (the Editor user and `SCRIPT_DEBUG`; the Editor variant adds a third, the login) after the shared seed steps, for the WordPress compatibility smoke tests (issue #21). They are only in the develop variant, never in the directory blueprint, and `check-blueprints.mjs` allows such trailing steps:

- `defineWpConfigConsts` sets `SCRIPT_DEBUG` to `true`. WordPress then loads unminified core scripts, and the browser console shows jQuery Migrate warnings (open the console on `/wp-admin/admin.php?page=gulo-link-in-bio`).
- A second user with the `editor` role (login `editor`, password `password`), to check that Editors reach the settings page through the `guloli_manage_settings` capability. This is a Playground-only demo credential for a throwaway in-browser site with the placeholder address `editor@example.com`; never reuse it anywhere real. The plugin activation grants the capability to the `editor` role, so no extra step is needed.

With `login: true` logging out of the administrator did not stick in testing, so [`docs/dev/playground/blueprint-develop-editor.json`](playground/blueprint-develop-editor.json) is a copy of the develop blueprint that ends with a `login` step for the Editor (it must come before the `SCRIPT_DEBUG` step: with the opposite order the page opened as administrator in testing) and opens the settings page directly:

| Variant | URL |
|---|---|
| Develop, logged in as administrator | `https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/develop/docs/dev/playground/blueprint-develop.json` |
| Develop, logged in as Editor | `https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/habakuk007/Gulo-link-in-bio-Wordpress-Plugin/develop/docs/dev/playground/blueprint-develop-editor.json` |

The Editor variant must stay identical to the develop blueprint except for `meta.title`, `meta.description`, `landingPage`, the `login` shorthand and the extra trailing steps; `check-blueprints.mjs` enforces this. Use a `login` step after the user is created, not the top-level `login` shorthand, which runs before the user exists.

When the settings schema changes (new, renamed or removed keys in `GULOLI_Settings::get_defaults()` or a changed links format), update the seed code in all three blueprint files (the directory blueprint and both develop variants) and check them against the schema at `https://playground.wordpress.net/blueprint-schema.json`. CI job `docs` runs `node .github/scripts/check-blueprints.mjs`: it fails when the files differ beyond the plugin source, `meta.description` (and, for the Editor variant, title, landing page and login) and the allowed trailing steps, when those trailing steps are not exactly the expected ones in the expected order, or when the seeded `guloli_settings` keys differ from `GULOLI_Settings::get_defaults()`. A blueprint that writes old keys would silently show defaults. After a release, confirm that the Live Preview button appears on the plugin page.

## Documentation

`docs/` is not part of the release ZIP. It is read on GitHub and published as a site with Zensical (`zensical.toml`, `overrides/`, `requirements-docs.txt` with exact versions, `.github/scripts/build-docs.sh`) by the workflow `.github/workflows/docs-pages.yml`:

| Path | Built from | When it updates |
|------|------------|-----------------|
| `/` | the latest GitHub release (tag) | on every run of the workflow |
| `/next/` | `develop` (banner "unreleased", `noindex`) | on every push to `develop` that changes the docs or the site config |

The settings page links to `/user/<language>/` and `readme.txt` to the root (`GULOLI_Admin::DOCS_BASE_URL`), so those always show the released docs. `versions.json` for the version selector is written by the workflow. The selector itself (`docs/javascripts/versions.js`, `docs/stylesheets/extra.css`) always comes from `develop`, also for the root, so fixes to it go live without a plugin release. Both files must therefore keep working with the docs of the latest release, and `extra.css` must not hold content styles. A release created with the `GITHUB_TOKEN` starts no `release: published` run (GitHub starts almost no workflows for events caused by that token), so after attaching the ZIP, `release-zip.yml` dispatches this workflow itself (job `docs`, the only one with `actions: write`). If that job fails, or for a tag whose `release-zip.yml` predates it, run it by hand to update the root (Actions → Docs site → Run workflow). If a release has no `zensical.toml` (releases before the Zensical setup), root is built from the tag's own files with the old script `.github/scripts/build-docs-site.mjs`; this fallback can be deleted once the first release with the Zensical config is out. CI checks the Markdown (markdownlint) and the relative links in `docs/`, `README.md`, `CLAUDE.md`, `AGENTS.md` and `.agents/`. To preview the site: `pip install -r requirements-docs.txt` and `zensical serve`.

Before a release, check that the user guides in `docs/user/` (English first, then the other languages) still match the settings page: new, renamed or removed settings and sections must be reflected. Translations that lag behind are noted in the release PR.
