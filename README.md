# Mystic Jade Theme for Phlix

A near-black cool-green UI theme for Phlix with bright teal accents.

## Overview

Mystic Jade extends the built-in `midnight` base with near-black cool-green
grounds (`#030a08` up through the elevation stack) and a bright teal accent
ramp led by `#2dd4bf`. The name is mood, not hue: where Jade's own accent is
jade-green (`#50c878`), Mystic Jade runs teal on darker grounds, with the
same quiet grain (both `0.035`) and a vignette and ambient glow re-tuned to
the teal hue.

## Installation

Install and enable are **two separate actions**: installing only stages the
plugin's code on disk — the theme appears in the picker only after it is
enabled.

**Admin UI** — *Admin → Plugins* (`/app/admin/plugins`), find **Mystic Jade**,
press **Install**, then flip its switch to enable it. The page posts this
repository's URL to `POST /api/v1/admin/plugins/install` and the server
supplies the catalog pin (exact `ref` + `artifactSha256`) itself; without a
catalog entry the install is refused outright — deliberate default-deny, with
the operator escape hatch `PHLIX_PLUGINS_ALLOW_UNVERIFIED=1` (phlix-server
`PluginLoader::ALLOW_UNVERIFIED_ENV`).

**CLI** — the same thing, from the server root. Pass the **repository URL**,
not the plugin name: the installer downloads from that string verbatim, and a
bare name is not downloadable.

```bash
php bin/phlix plugin:install https://github.com/detain/phlix-plugin-mystic-jade-theme
php bin/phlix plugin:enable  phlix-plugin-mystic-jade-theme
php bin/phlix plugin:list
```

`composer require` into the host checkout is not the supported install path —
the plugin loader manages its own per-plugin vendor directory.

## Color Palette

### Core Colors

| Token | Hex | Usage |
|-------|-----|-------|
| `--bg` | `#030a08` | Page background |
| `--surface` | `#071210` | Card/panel backgrounds |
| `--surface-2` | `#0e1f18` | Elevated surfaces |
| `--surface-3` | `#152b22` | Highest elevation |
| `--surface-glass` | `rgba(7, 18, 16, 0.65)` | Translucent frosted surfaces (overlays) |
| `--surface-glass-strong` | `rgba(3, 10, 8, 0.85)` | Opaque-tier glass (docks, auth card, player panels) |
| `--accent` | `#2dd4bf` | Primary accent (teal-400) |

### Accent Variants

| Token | Hex | Usage |
|-------|-----|-------|
| `--accent-hover` | `#5eead4` | Hover state accent |
| `--accent-active` | `#14b8a6` | Active/pressed state |
| `--accent-soft` | `rgba(45, 212, 191, 0.12)` | Soft accent-tinted fills |
| `--accent-ring` | `rgba(45, 212, 191, 0.60)` | Focus ring color |
| `--accent-text` | `#5eead4` | Accent-tinted foreground text on the dark surfaces |

### Text Colors

| Token | Hex | Usage |
|-------|-----|-------|
| `--text` | `#e8f5f0` | Primary text |
| `--text-muted` | `#9cb8ac` | Secondary text |
| `--text-subtle` | `#779889` | Tertiary text |
| `--text-faint` | `#6f8e82` | Disabled/hint text (placeholder ink — AA-pinned on every painted ground, see `tests/TokenContrastTest.php`; themes-026 lift 2026-12-28) |
| `--text-on-accent` | `#02100d` | Dark ink drawn on solid `--accent` fills (buttons, badges) |

### Border Colors

| Token | Hex | Usage |
|-------|-----|-------|
| `--border` | `#1a3028` | Default borders |
| `--border-subtle` | `#101e19` | Subtle borders |
| `--border-strong` | `#2a4a3c` | Emphasized borders |

### Boundary contrast posture [S-themes-22]

Measured against the seven graded surfaces
`tests/TokenContrastTest.php` grades (the elevation stack, both composited
glass layers, and the input fill), the graded boundary tiers are
`--border` `#1a3028` at 1.07..1.42:1 and `--border-strong` `#2a4a3c` at 1.53..2.04:1;
`--border-subtle` `#101e19` is inner-separator decoration, pinned only by
the luminance-ramp law. These are decorative hairlines — below WCAG
1.4.11's 3:1 non-text floor on every ground — and deliberately so until
the owner rules on a boundary lift; no shipped hex moves here.

Where the host paints it: phlix-ui sets `var(--border)` panel and control
rules and `var(--border-strong)` card and menu outlines (68
`var(--border-strong)` seats across 49 files, measured at phlix-ui f07d5abb23f6, e.g. `MediaCard.vue`,
`UserMenu.vue`, `AuthCard.vue`), while its static contrast lock
`src/tokens/contrast.test.ts` designates `--border*` decorative and grades
no boundary ratio. The theme-side twin carries the duty: every sub-floor
pair is pinned as measured `BOUNDARY_DEBT`, and a `--border-strong` lift
that clears 3:1 reddens that debt law, forcing each row's retirement into
positive law. The luminance ramp subtle < border < strong stays strict
either way.

### Atmosphere

| Token | Value | Usage |
|-------|-------|-------|
| `--ambient` | `rgba(45, 212, 191, 0.15)` | Ambient glow |
| `--vignette` | `rgba(0, 8, 5, 0.5)` | Edge darkening |
| `--grain-opacity` | `0.035` | Film grain effect |

### Legacy `--color-*` Aliases

| Token | Hex | Usage |
|-------|-----|-------|
| `--color-bg` | `#030a08` | Legacy alias — mirrors `--bg` |
| `--color-surface` | `#071210` | Legacy alias — mirrors `--surface` |
| `--color-text` | `#e8f5f0` | Legacy alias — mirrors `--text` |
| `--color-text-muted` | `#9cb8ac` | Legacy alias — mirrors `--text-muted` |
| `--color-border` | `#1a3028` | Legacy alias — mirrors `--border` |

`phlix-tokens/src/css/colors.css` declares every `--color-*` name as a
`var(--modern-token)` indirection inside each theme block, so these explicit
values are belt-and-braces for un-migrated `var(--color-*)` readers rather
than a second cascade layer.

## Theme Tokens

The payload is the single source of truth in
[`MysticJadePlugin::providedThemes()`](src/MysticJadePlugin.php) — a theme
envelope (`id` / `name` / `dark` / `extends`) plus 28 CSS custom properties,
names keeping their `--` prefix on the wire. All 28 tokens and their exact
values are tabled above; a trimmed sketch of the real shape:

```json
{
  "id": "mystic-jade",
  "name": "Mystic Jade",
  "dark": true,
  "extends": "midnight",
  "tokens": {
    "--accent": "#2dd4bf",
    "--accent-text": "#5eead4",
    "--bg": "#030a08",
    "--text-on-accent": "#02100d"
  }
}
```

The `--accent-*` ramp carries one teal hue. `--accent-text` is an
accent-tinted foreground for text sitting on the dark surfaces — the text
color for chips filled with solid `--accent` is `--text-on-accent`.

### Palette drift: why this ramp stayed put [themes-038, phlix-themes::S-themes-016]

Until 2026-12-28 this ramp's `--accent-hover` `#5eead4` and
`--accent-active` `#14b8a6` were byte-identical with Emerald Abyss's, the
two `--accent` values (`#2dd4bf` vs `#2dd4a8`) differed only in the blue
channel, and both focus rings shared the `rgba(45, 212, *)` base — in the
appearance gallery the themes separated by surface hue alone. The owner
ruled (phlix-themes::S-themes-016) that **Emerald Abyss moves** and this
teal ramp is the canonical one: Mystic Jade's docs declare teal its
identity, while Emerald Abyss's name promises emerald. Emerald rotated to
a true emerald green (hue ~148), 24 degrees clear of this hue-172 teal.
**No value changes here** — this is the ramp that was kept. The two themes
are now separable beyond surface hue alone; every AA / ring / adjacency
figure on the moved side was re-measured green.

## Requirements

- PHP >= 8.3
- Phlix >= 0.44.0

## Development

Install dependencies:

```bash
composer install
```

Run the test suite (`phpunit.xml`, bootstrapped by `tests/bootstrap.php`):

```bash
composer test
```

Run static analysis (`phpstan.neon`, level 9) and coding standards (`phpcs.xml`, PSR-12):

```bash
composer phpstan
composer phpcs
```

Both static gates cover `scripts/security-audit-check.php` as well as the
PHP source: the S440 gate script is analyzed at level 9 with zero ignores
and checked under PSR-12 (two sniffs are scoped off for `scripts/` only —
the reasons are pinned in `phpcs.xml`; the script itself is a byte-frozen
family template).

`tests/bootstrap.php` loads `dev-stubs/LifecycleInterface.php` and `dev-stubs/ThemeSourceInterface.php` only when the real host contracts are absent, so the suite runs outside a Phlix server checkout. `.github/workflows/test.yml` runs the same three checks on PHP 8.3, 8.4 and 8.5, plus the S440 dependency-audit leg (`composer-audit` job — `php scripts/security-audit-check.php`, locked down by `tests/SecurityAuditCheckTest.php`).

## License

MIT License - see [LICENSE](LICENSE) for details.
