---
name: wp-release
description: Execute the full release workflow for the Gulo Link-in-Bio WordPress plugin. Use when asked to release a new version, cut a release, bump the version, tag a release, update the changelog, or prepare a new plugin version.
---

# WordPress Plugin Release — Gulo Link-in-Bio

Release workflow (git-flow): release branch → version bump → changelog → release PR into `main` → tag on `main` → deploy to WordPress.org → back-merge `main` into `develop`.

## When to Use

- Releasing a new plugin version
- Bumping the version after a bug fix or feature
- Preparing a release for WordPress.org SVN submission

## Prerequisites

- `gh` CLI authenticated (`gh auth status`)
- Clean working tree (`git status`)
- All features for the release merged into `develop`; start from an up-to-date `develop`. Once the release branch is cut, `develop` may keep receiving features for the next release; they do not ship

## Workflow

### Step 1: Determine the new version

```bash
git log --oneline $(git describe --tags --abbrev=0)..HEAD
```

Semantic Versioning, always three parts (`MAJOR.MINOR.PATCH`):

- **Patch** (`0.3.2` → `0.3.3`): bug fixes, no API changes
- **Minor** (`0.3.2` → `0.4.0`): new features, backwards-compatible
- **Major**: breaking changes (option key renames, capability rename, class renames)

### Step 2: Create the release branch

```bash
git switch develop && git pull
git switch -c release/X.Y.Z
```

### Step 3: Bump the version everywhere

Update all of these to `X.Y.Z` (they must be identical):

- `gulo-link-in-bio.php`: the `Version:` header and `define( 'GULOLI_VERSION', 'X.Y.Z' );`
- `package.json`: the `"version"` field
- `readme.txt`: `Stable tag:` (and `Tested up to:` if tested against a newer WordPress version)
- `languages/gulo-link-in-bio.pot`: the `Project-Id-Version` header

### Step 4: Write the changelog entry

```bash
git log $(git describe --tags --abbrev=0)..HEAD --format="%s%n%b"
```

Add the entry at the TOP of `== Changelog ==` in `readme.txt` (and mirror it in `changelog.txt` as the repo does), following `.agents/instructions/readme-txt.instructions.md`:

```text
= X.Y.Z =
* Fixed: <description>
* Added: <description>
```

- One bullet per logical change, verb prefix `Fixed`, `Added`, `Changed`, `Removed`, `Improved`
- Omit CI-only or formatting-only changes
- Add an `== Upgrade Notice ==` entry only for breaking changes

### Step 5: Run the checks

```bash
composer run lint:php
composer run test:unit
npm run lint:js
npm run lint:css
```

If strings changed: `composer run make:pot` and `composer run make:mo` (see `/translate-de`). Run `/wp-security-review` on the release diff.

### Step 6: Commit and open the release PR into `main`

```bash
git add gulo-link-in-bio.php package.json readme.txt changelog.txt languages/
git commit -m "chore(release): prepare version X.Y.Z"
git push -u origin release/X.Y.Z
bash .agents/skills/gh-bot/gh-bot.sh pr release/X.Y.Z "Release X.Y.Z" --body-file <path>
```

`gh-bot.sh pr` opens PRs against `main` for `release/*` and `hotfix/*`, and against `develop` for every other branch. The user reviews and merges; never merge as the bot. Validate `readme.txt` (Step 10) before merging.

### Step 7: Tag on `main`

After the release PR is merged:

```bash
git switch main && git pull
bash .github/scripts/build-release.sh <tmpdir>
```

What ships is controlled by `.distignore`, not by `export-ignore` in `.gitattributes`. The script (needs `rsync`, `unzip`, and `zip` or Python; on Windows use WSL) builds the same file set as the deploy action from a clean checkout, lists it and fails on common tooling files and on files git does not track; check the list for other files that should not ship. Then tag and push:

```bash
git tag X.Y.Z
git push origin X.Y.Z
```

Pushing the tag starts `.github/workflows/deploy.yml` (10up deploy action, environment `Deploy`, reviewer approval required). It publishes the plugin to WordPress.org SVN and the artwork in `.wordpress-org/` to the SVN `assets/` folder.

**Pushing the tag makes the release live on WordPress.org.** Confirm with the user before pushing it. The tag also starts `.github/workflows/release-zip.yml`, which creates the GitHub release with generated notes and attaches the ZIP, so do not create it yourself. To set your own title or notes, edit it after that workflow has finished:

```bash
gh release edit X.Y.Z --title "vX.Y.Z" --notes-file release-notes.md
```

After attaching the ZIP, `release-zip.yml` also starts the docs site build, so the released docs update on their own. Check that a `workflow_dispatch` run of "Docs site" appeared and succeeded (`gh run list --workflow docs-pages.yml`). If it is missing or failed, run it by hand once `release-zip.yml` has finished:

```bash
gh workflow run docs-pages.yml
```

### Step 8: Back-merge `main` into `develop`

So that `develop` gets the version bump, the changelog and any fixes made on the release branch, open a PR from `main` into `develop`:

```bash
bash .agents/skills/gh-bot/gh-bot.sh pr main "Merge main back into develop (X.Y.Z)" "<body>"
```

It needs no content review (it only syncs). Merge it with a merge commit, not squash or rebase, so `main` stays an ancestor of `develop`. Open it right after the tag, with no other commits on `main` in between (otherwise they ride along unnoticed), and before the next release branch is cut. If it conflicts, resolve the version and changelog files in favour of `main`; for any other file keep the `develop` side if the change landed on `develop` after the release branch was cut, and ask the user when unsure.

### Step 9: Refresh the readme translations (after the tag)

The readme strings change with every release. Once the new `Stable tag` is live on WordPress.org, follow the workflow in `languages/readme-translations/README.md`: export the strings per locale, translate new or changed ones (`/translate-de` for `de_DE` informal and `de_DE_formal`), save as `readme-<locale>.po` and import them on the GlotPress locale pages. Not part of the release ZIP.

### Step 10: Validate readme.txt (recommended before merging the release PR)

Open <https://wordpress.org/plugins/developers/readme-validator/> and paste the contents of `readme.txt`.

## Troubleshooting

| Problem | Solution |
|---------|----------|
| Tag already exists | `git tag -d X.Y.Z && git push origin :X.Y.Z`, then re-tag (only with the user's approval) |
| `Stable tag` mismatch | `Version:` header, `GULOLI_VERSION` and `Stable tag:` must be identical |
| readme.txt validator errors | Short description ≤ 150 chars, `Tested up to` as `X.Y` |
