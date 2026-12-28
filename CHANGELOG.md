# Changelog — phlix-plugin-mystic-jade-theme

Format: [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow
Semantic Versioning. `plugin.json`'s `version` is the shipped marker. This file
was created on 2026-12-02 by the S-themes-12 theme-family convention step — the
sample theme is the reference holder of this history surface — so every later
change in this repo has a readable home beyond the git log.

## [Unreleased]
### jade85 — PHP 8.5 compatibility wave: verified, no code change needed (2026-12-27)

Owner ruling 2026-12-27 put every phlix repo through a PHP 8.5 compatibility
wave. The audit outcome for this plugin is **already compatible**:
`composer.json` declares `"php": ">=8.3"` with an open ceiling and no
`config.platform` pin, the committed lock's platform clause is `php >=8.3`,
and `.github/workflows/test.yml` has carried the 8.5 matrix leg since pre-wave
commit `553d7f0` (2026-11-13) — so no constraint or source edit was required.
This entry is the record the wave owes, curing `jade85-r1-01`: the lane ran
green gates (battery logs under `/tmp/px-85-phlix-plugin-mystic-jade-theme/`)
but left no artifact in the repo tying them to a change.

Full gate battery re-run on both runtimes against a vendor tree genuinely
built by the PHP 8.5 binary (cure logs under `/tmp/px-85-cure-mystic/`). A
follow-up review found the wave's original 8.5 install evidence was a no-op —
its log read "Nothing to install, update or remove", so the 8.5 gates had run
on the tree the 8.3 binary materialized. Cured by removing `vendor/` and
re-running `composer install` with the PHP 8.5.14 composer against the
committed lock: `composer-install-85.log` records "Package operations:
31 installs, 0 updates, 0 removals", and every gate below was then re-run on
that 8.5-installed tree. PHPUnit 54 tests / 1320 assertions OK on both
8.3.38 and 8.5.14; PHPStan `[OK] No errors` on both (the 8.3 log additionally
carries an environment-only `phpstan_turbo` extension-version NOTE — the
accelerator stays inactive and analysis is unaffected); PHPCS exit 0 on both;
`composer check-platform-reqs` all-success under PHP 8.5.14; security audit
(`scripts/security-audit-check.php`) passes on the whole 31-package lock on
both.

### S-themes-19 — Dead-alias law, README palette drift guard, lifecycle standard (2026-12-10)

Family test laws ported per S-themes-19. (1) Dead colour-alias law — shipped
payloads must never set the ten alias tokens no shipped SPA rule reads (S228
origin; the S-themes-11 re-census of 2026-12-02 at phlix-ui 14eb7ca8 split the
original thirteen into ten dead and three re-livened; finding phlix-themes-024).
Repos whose suites already carry an equivalent or broader law (sample's
thirteen-name list, obsidian-flame's exact-set alias pin) keep it. (2) A
README-to-payload palette drift guard now re-checks every table and bullet hex
citation in this README against providedThemes(), with theme-id and alias arms
and an anti-vacuity floor pin (finding phlix-themes-025). (3) Lifecycle
standard — subscribedEvents() is pinned with a strict empty-array comparison,
and the remaining always-true assertion sites were replaced with real
postconditions (zero-container-interaction doubles plus state pins). Test-only;
zero token-value moves (colour values are owner-gated).


## [1.0.0] — 2026-08-07 (`d77504a`), tagged 2026-11-02

### Added
- Initial release: Mystic Jade theme plugin (`d77504a`, 2026-08-07), built on the estate's
  reference `ui-theme` plugin shape (`ThemeSourceInterface`).
- The annotated `v1.0.0` tag was cut in the 2026-11-02 estate theme-tag wave,
  peeling to `6056046` (repo tip at tag time, 2026-10-30). The phlix-plugins catalog
  release entry tracks that tag; everything between `d77504a` and the tag is
  recorded in the git log.
