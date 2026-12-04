# Release process

This page describes how a version gets from a branch to WordPress.org. The step-by-step checklist for the person who releases is the `/wp-release` skill ([.agents/skills/wp-release/SKILL.md](../../.agents/skills/wp-release/SKILL.md)); this page explains the process behind it.

## Branches

| Branch | Role |
|--------|------|
| `main` | The released state, what is on WordPress.org. Version tags are created on `main` |
| `develop` | Integration branch for further development. Pull requests go against it |
| `feature/<issue>-<topic>`, `fix/<issue>-<topic>`, `chore/<issue>-<topic>`, `docs/<issue>-<topic>` | Short-lived work branches |
| `release/X.Y.Z` | Optional: version bump and changelog before the release pull request |

Urgent security fixes may go to `main` first (branch `hotfix/*`) and are merged back into `develop`. See [CONTRIBUTING.md](../../CONTRIBUTING.md) for the workflow.

## Release

1. **Prepare on `develop`:** all changes are merged and CI is green. Run the Plugin Check including the runtime checks, and run `/wp-security-review` on the release diff.
2. **Version and changelog:** in a pull request, set `Version:` and `GULOLI_VERSION` in `gulo-link-in-bio.php` and `Stable tag:` in `readme.txt` (all identical), update `Tested up to`, and add the changelog entry (and an Upgrade Notice only for breaking changes). Follow [.agents/instructions/readme-txt.instructions.md](../../.agents/instructions/readme-txt.instructions.md).
3. **Release pull request:** `develop` into `main`. Open it with `bash .agents/skills/gh-bot/gh-bot.sh pr develop "Release X.Y.Z" --body-file <path>` (as the bot, so the developer can approve). CI must pass, including the job "Release files" that builds the file set and the ZIP.
4. **Tag:** create the tag (`X.Y.Z`) on the merge commit on `main` and push it.

## What the tag starts

| Workflow | What it does |
|----------|--------------|
| `.github/workflows/deploy.yml` | Deploys to the WordPress.org SVN with the 10up action. The job waits for the approval of the environment `Deploy`, which holds the SVN secrets. **Pushing to SVN makes the release live** for all users with their next update check |
| `.github/workflows/release-zip.yml` | Builds `gulo-link-in-bio-X.Y.Z.zip` and attaches it to the GitHub release. It needs no approval and never touches the SVN. The tagged commit must be contained in `main` |

`.github/workflows/plugin-check.yml` runs the WordPress.org Plugin Check on the release file set for every pull request.

## What is shipped

The package contains the plugin code, `includes/`, `templates/`, `assets/`, `languages/` (`.po` and `.mo`), `readme.txt`, `changelog.txt` and `LICENSE`. Everything in `.distignore` is excluded: tests, tooling, AI and editor files, `.github`, `docs/`, `README.md`, `CONTRIBUTING.md`, `SECURITY.md`, the readme translations and the `.pot` template. CI checks the file set on every pull request (`.github/scripts/build-release.sh`; it needs `rsync`, `unzip` and `zip` or Python, on Windows use WSL). Screenshots, banner and icon come from `.wordpress-org/` and go to the SVN `assets/` folder, not into the plugin. `composer run package` still builds a ZIP for manual uploads.

## Documentation

`docs/` is not part of the release. The documentation is read on GitHub, on the default branch; it reaches readers with the release merge. CI checks the Markdown (markdownlint) and the relative links in `docs/`, `README.md`, `CLAUDE.md`, `AGENTS.md` and `.agents/`.
