# Contributing to Gulo Link-in-Bio

## Development Setup

### Requirements

- PHP 7.4+
- Composer
- Node.js 20+ (needed by the npm lint tools)
- npm
- WP-CLI (for i18n commands — install from [wp-cli.org](https://wp-cli.org/))

### Clone and install

```bash
# Fork on GitHub first, then clone your fork
git clone https://github.com/habakuk007/Wordpress-LinkInBio-Template.git gulo-link-in-bio
cd gulo-link-in-bio

# PHP dependencies (WPCS, PHPUnit, etc.)
composer install

# JS dependencies (ESLint, Stylelint)
npm install
```

---

## File Structure

```text
gulo-link-in-bio/
├── gulo-link-in-bio.php               ← Plugin entry point
├── uninstall.php                 ← Removes options and capability on plugin deletion
├── readme.txt                    ← WordPress.org directory listing
├── includes/
│   ├── class-guloli-plugin.php    ← Bootstrap, lifecycle, capability grants
│   ├── class-guloli-settings.php  ← Options helper & sanitizers
│   ├── class-guloli-admin.php     ← Admin menu, settings page, cache purge
│   └── class-guloli-frontend.php  ← Page template, assets, SEO meta, admin bar
├── templates/
│   ├── page-simple-bio-links.php      ← Full HTML page (DOCTYPE → wp_footer)
│   └── display.php               ← Profile + links + footer partial
├── assets/
│   ├── css/frontend.css          ← Frontend styles
│   ├── css/admin.css             ← Admin styles
│   └── js/admin.js               ← Admin JS (links repeater, media, colors)
├── languages/
│   ├── gulo-link-in-bio.pot           ← Translation template
│   ├── gulo-link-in-bio-de.po         ← German, informal (source)
│   ├── gulo-link-in-bio-de.mo         ← German, informal (compiled)
│   ├── gulo-link-in-bio-de_DE_formal.po ← German, formal (source)
│   ├── gulo-link-in-bio-de_DE_formal.mo ← German, formal (compiled)
│   ├── gulo-link-in-bio-fr_FR.po      ← French (source)
│   ├── gulo-link-in-bio-fr_FR.mo      ← French (compiled)
│   ├── gulo-link-in-bio-es_ES.po      ← Spanish (source)
│   ├── gulo-link-in-bio-es_ES.mo      ← Spanish (compiled)
│   ├── gulo-link-in-bio-uk.po         ← Ukrainian (source)
│   ├── gulo-link-in-bio-uk.mo         ← Ukrainian (compiled)
│   ├── gulo-link-in-bio-zh_CN.po      ← Chinese, Simplified (source)
│   ├── gulo-link-in-bio-zh_CN.mo      ← Chinese, Simplified (compiled)
│   ├── gulo-link-in-bio-zh_TW.po      ← Chinese, Traditional (Taiwan) (source)
│   ├── gulo-link-in-bio-zh_TW.mo      ← Chinese, Traditional (Taiwan) (compiled)
│   ├── gulo-link-in-bio-zh_HK.po      ← Chinese, Traditional (Hong Kong) (source)
│   └── gulo-link-in-bio-zh_HK.mo      ← Chinese, Traditional (Hong Kong) (compiled)
├── docs/                         ← Developer docs (architecture, security model, release)
├── SECURITY.md                   ← Security policy (report problems privately)
├── .distignore                   ← Files excluded from the WordPress.org release
├── bin/
│   └── install-wp-tests.sh   ← One-time integration test environment setup
├── tests/
│   ├── bootstrap.php                 ← Integration test bootstrap (WP env)
│   ├── unit/
│   │   ├── bootstrap.php             ← Unit test bootstrap (Brain\Monkey)
│   │   └── Test_GULOLI_Settings.php     ← Unit tests for GULOLI_Settings
│   └── integration/
│       └── class-test-gulo-plugin.php ← Integration tests (WP_UnitTestCase)
├── .github/
│   ├── copilot-instructions.md
│   ├── instructions/             ← Copilot domain rules (WP, CSS, a11y)
│   └── workflows/ci.yml
├── .vscode/
│   ├── extensions.json
│   └── settings.json
├── CLAUDE.md
├── CONTRIBUTING.md
├── composer.json
├── package.json
├── phpcs.xml
├── phpunit.xml.dist              ← PHPUnit config (integration tests)
├── phpunit.unit.xml              ← PHPUnit config (unit tests)
├── .wp-env.json                  ← wp-env / Docker config
└── .editorconfig
```

---

## Coding Standards

All PHP must pass WPCS (WordPress Coding Standards) with zero errors:

```bash
composer run lint:php
composer run fix:php   # auto-fix style issues
```

All JS must pass ESLint, and all CSS must pass Stylelint:

```bash
npm run lint:js
npm run lint:css
```

### Key conventions

- **Prefix**: Classes `GULOLI_`, functions, hooks and options `guloli_`, JS globals `guloAdmin.*`
- **Text domain**: `gulo-link-in-bio` in every i18n call
- **Capability**: Use `guloli_manage_settings` for content and `guloli_manage_design` for design/technical options (not `manage_options`) for all permission checks
- **Escape on output**: `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`
- **Sanitize on input**: `sanitize_text_field()`, `sanitize_hex_color()`, `esc_url_raw()`
- **No inline JS/CSS** — CSS custom properties are injected via `wp_add_inline_style()`
- **Assets** — enqueued lazily, only when the Gulo Link-in-Bio page template is active

See `CLAUDE.md` for the full rules reference.

---

## Tests

Tests are split into two suites:

### Unit tests (`tests/unit/`)

Use [Brain\Monkey](https://brain-wp.github.io/BrainMonkey/) to stub WordPress functions. No database or WordPress installation required — run them anywhere:

```bash
composer run test:unit
```

- Test file naming: `Test_ClassName.php` containing `class Test_ClassName extends TestCase`.
- `phpunit.unit.xml` scans the whole folder for `Test_*.php`, so a new test file runs without being registered. Tests must not depend on run order: set up everything in the file's own `setUp()`. Brain\Monkey keeps functions it defined (for example `pll_current_language`) and a `define()` cannot be undone, so tests that rely on a function or constant being absent or present run in a separate process (`@runInSeparateProcess`, `@preserveGlobalState disabled`). Check with `vendor/bin/phpunit -c phpunit.unit.xml --order-by=random`.
- Every new public method in `includes/` should have corresponding unit test coverage.
- WordPress functions must be stubbed with `Functions\when()` or `Functions\expect()`.

### Integration tests (`tests/integration/`)

Require a real WordPress environment and database. Two options:

**Option A — local MySQL:**

```bash
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
WP_TESTS_DIR=/tmp/wordpress-tests-lib composer run test
```

**Option B — Docker via wp-env (requires Docker Desktop):**

```bash
npx @wordpress/env start
composer run test
```

Integration tests run automatically in CI on every push via the `phpunit` GitHub Actions job.

---

## Translations

Translatable strings use `esc_html__()`, `__()`, `esc_attr_e()`, etc. with the domain `gulo-link-in-bio`.

After adding or changing user-visible strings:

```bash
# Re-extract strings
composer run make:pot

# Edit the relevant .po file (e.g. languages/gulo-link-in-bio-de.po) in Poedit or a text editor

# Recompile all .po → .mo
composer run make:mo
```

Shipped locales: `de` (informal, du), `de_DE_formal` (formal, Sie), `fr_FR`, `es_ES`, `uk`, `zh_CN` (informal, 你), `zh_TW` and `zh_HK` (formal, 您).

---

## Commit Messages

Use the conventional format:

```
type: short description (imperative, no period)

Optional body — explain *why*, not *what*.
```

Types: `feat`, `fix`, `docs`, `refactor`, `test`, `build`, `chore`

Examples:
```
feat: add cache purge on settings save
fix: resolve Yoast SEO duplicate canonical
docs: add translation workflow to README
```

---

## Pull Requests

1. Fork the repository and create a feature branch from `develop`.
2. Make your changes and ensure all linters and tests pass.
3. Open a PR against `develop` with a clear description of what changed and why. Only `release/*` and `hotfix/*` branches go against `main`.
4. Link any related issue in the PR description.

PRs that introduce new options must:
- Add a sanitize callback in `GULOLI_Settings`
- Add the key to the settings table in `README.md`
- Update `CLAUDE.md` if the key is important for AI context

---

## Release Process

Branches: `main` is the released state, `develop` is the integration branch. A release is cut from `develop` as `release/X.Y.Z`, merged into `main`, tagged there, and `main` is merged back into `develop`. Urgent fixes use `hotfix/*` branches, which go against `main` and are merged back into `develop` the same way. The full process is in [docs/dev/release.md](docs/dev/release.md); the checklist for the person who releases is the `/wp-release` skill ([.agents/skills/wp-release/SKILL.md](.agents/skills/wp-release/SKILL.md)).

1. Cut `release/X.Y.Z` from an up-to-date `develop`.
2. Update the version string in **all** places:
   - `gulo-link-in-bio.php` — plugin header `Version:` and `GULOLI_VERSION` constant
   - `package.json` — `"version"` field
   - `readme.txt` — `Stable tag:` header (use a plain version number, e.g. `1.0.0`)
   - `languages/gulo-link-in-bio.pot` — the `Project-Id-Version` header
3. Add a `== Changelog ==` entry in `readme.txt` (and `changelog.txt`), and an `== Upgrade Notice ==` entry if the update needs user action.
4. Run all linters and tests (`composer run lint:php`, `composer run test:unit`, `npm run lint:js`, `npm run lint:css`).
5. Run `composer run make:pot` and update PO files if strings changed, then `composer run make:mo` to recompile the MO files.
6. Commit with message `chore(release): prepare version X.Y.Z`, push the branch and open a PR from `release/X.Y.Z` into `main`.
7. After it is merged, tag the merge commit on `main` and push the tag:
   ```bash
   git switch main && git pull
   git tag X.Y.Z
   git push origin X.Y.Z
   ```
8. The `deploy.yml` GitHub Actions workflow runs on the tag (after the environment approval) and deploys to WordPress.org SVN. `release-zip.yml` attaches the release ZIP to the GitHub release.
9. Open a PR from `main` into `develop` and merge it with a merge commit (not squash), so `develop` gets the version bump and changelog.

To build a ZIP for a manual upload, run `composer run package`. It runs `.github/scripts/build-release.sh`, the same script CI and the release workflow use, so the ZIP (`build/gulo-link-in-bio-{version}.zip`) holds the same files as the release; what is left out is defined in `.distignore`. The script packs the working tree, including uncommitted changes, so build from a clean checkout. It fails if the file set holds a file git does not track, ignored files included. Outside a git checkout it only warns, so build from a clone. It needs `bash`, `rsync`, `unzip` and `zip` or Python; on Windows run it in WSL:

```powershell
wsl bash .github/scripts/build-release.sh
```

---

## WordPress.org Submission (first time only)

Before the automated deploy can work, the plugin must be manually submitted for review:

1. Ensure you have a [WordPress.org account](https://login.wordpress.org/register).
2. Go to [wordpress.org/plugins/developers/add/](https://wordpress.org/plugins/developers/add/).
3. Submit the plugin ZIP with a brief description.
4. Wait for the review team to approve the submission (typically 1–2 weeks).
5. Once approved, you receive an SVN repository URL and the plugin slug is confirmed.
6. Add your WordPress.org credentials as GitHub repository secrets:
   - `SVN_USERNAME` — your WordPress.org username
   - `SVN_PASSWORD` — your WordPress.org password or [application password](https://make.wordpress.org/core/2020/10/23/application-passwords-integration-guide/)
7. Make sure the `SLUG` in `.github/workflows/deploy.yml` matches the approved slug.
8. Complete the plugin artwork (see `.wordpress-org/README.md`):
   - Export `icon-128x128.png` and `icon-256x256.png` from `icon.svg`
   - Create `banner-772x250.png` and `banner-1544x500.png`
   - Capture screenshots `screenshot-1.png` through `screenshot-5.png`
9. Push the first version tag to trigger the deploy workflow.

### Pre-submission checklist

- [ ] `readme.txt` is valid (check at [wordpress.org/plugins/developers/readme-validator/](https://wordpress.org/plugins/developers/readme-validator/))
- [ ] `Stable tag` in `readme.txt` matches the version in `gulo-link-in-bio.php`
- [ ] All strings use `gulo-link-in-bio` text domain
- [ ] No calls to external services without user consent
- [ ] No obfuscated code, no minified code without source
- [ ] Plugin uses WordPress's bundled libraries (jQuery, etc.) — does not bundle its own
- [ ] All linters pass: `composer run lint:php`, `npm run lint:js`, `npm run lint:css`
- [ ] Plugin deactivation removes the custom capability cleanly (via `GULOLI_Plugin::deactivate()`)
- [ ] Plugin deletion removes all options and capabilities cleanly (via `uninstall.php`)
- [ ] Screenshots and banner artwork are in `.wordpress-org/`
- [ ] `readme.txt` `Screenshots` section matches the number of screenshot files
