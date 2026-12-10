<!-- Security fix for a problem that is not public yet? Do not open a public pull request. See SECURITY.md. -->

## What and why

<!-- What does this pull request change, and why? Link the issue: "Closes #123". -->

## How it was tested

<!-- For example: the page with the Gulo Link-in-Bio template checked in the browser, PHP versions, commands that were run. -->

## Checklist

- [ ] The pull request goes against `develop` (only `release/*` and `hotfix/*` branches go against `main`; the `main` → `develop` back-merge after a release goes against `develop`).
- [ ] `composer run lint:php` and `composer run test:unit` pass (`npm run lint:js` and `npm run lint:css` when JS or CSS changed).
- [ ] Nothing from the "What NOT to Change Without Asking" list in `CLAUDE.md` was renamed (option names `guloli_settings` / `guloli_links`, the template path, the `GULOLI_` / `guloli_` prefixes, the `sanitize_*` callbacks, the capability slug).
- [ ] `readme.txt` (changelog) is updated, if users notice the change.
- [ ] Strings are translatable (text domain `gulo-link-in-bio`) and `.po` / `.mo` are updated if strings changed.

## Security checklist

Tick each line, or write "n/a" behind it if the pull request does not touch that area.

- [ ] **Escaping:** every output is escaped late, with the right function (`esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`).
- [ ] **Sanitizing:** every input (`$_GET`, `$_POST`, settings fields, links) is sanitized and validated before it is used or saved.
- [ ] **Nonce:** every form and every action that changes something checks a nonce.
- [ ] **Capability:** every action that changes something checks `current_user_can( 'guloli_manage_settings' )`, never `manage_options`.
- [ ] No new request to an external host, and no new file loaded from an external host in the visitor's browser (or it is described in `readme.txt`).
