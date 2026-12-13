# AGENTS.md

Guidance for OpenCode sessions in this repo. Only One Device Login Limit
limits each user to a single active device/session: on login it tracks the
active session (`coder_*` user-meta keys are compatibility-critical — do not
rename them or the underlying hooks), destroys other sessions, and stamps
last-active times via `current_time('timestamp')`.

## Build & verify

- No JS build step. PHP plugin; floors: `Requires at least: 5.0`,
  `Requires PHP: 7.2` (do not raise floors in a patch).
- Tests: `php tests/run.php` (dependency-free stub runner; notices are
  promoted to failures). CI also lints on PHP 7.2 and 8.6.
- Text domain is the plugin slug `only-one-device-login-limit` (header,
  literals, and POT filename must all agree). Plugin Check: shipped-code
  errors must be 0; findings inside `tests/` and `.github/` are not shipped
  (excluded from distribution staging).

## Releasing a version

Bump the version in all of these:

- `only-one-device-login-limit.php` → `Version:` header,
  `CODER_LIMIT_LOGIN_VERSION`, the `$coder_limit_login_version` property
  default, and its fallback in the loader
- `tests/run.php` version assertions
- `readme.txt` → `Stable tag:` **and** top entry in `== Changelog ==`

`Tested up to` lives in `readme.txt` only; raise it only after verification
on the target WP version. Keep changelog entries for security fixes vague —
never name endpoints, capabilities, parameters, or reproduction steps.

Release flow: branch `fix/X.Y.Z-hotfix` → PR → merge to `main` first, then
tag `vX.Y.Z` pointing at a commit on `main` (the deploy guard enforces
ancestry). The deploy workflow is release-triggered: publish a
non-prerelease GitHub Release to deploy to WordPress.org SVN
(`wordpress-org` environment + tag policy `v*`; `SVN_USERNAME`/`SVN_PASSWORD`
repo secrets). Dry-runs via `workflow_dispatch` (`ref=<tag>`,
`dry_run=true`) build/package only and never commit to SVN. **Attach the
built ZIP + `.sha256` to the Release** — the deploy job downloads the asset
from the Release, not from workflow artifacts.
