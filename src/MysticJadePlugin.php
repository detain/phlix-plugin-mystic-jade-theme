<?php

/**
 * Phlix Mystic Jade theme plugin.
 *
 * @copyright 2026 Joe Huss <detain@interserver.net>
 * @license   MIT
 */

declare(strict_types=1);

namespace Phlix\MysticJade;

use Phlix\Shared\Plugin\LifecycleInterface;
use Phlix\Theming\ThemeSourceInterface;
use Psr\Container\ContainerInterface;

/**
 * Mystic Jade — a near-black cool-green ui-theme for Phlix.
 *
 * A single-theme plugin that extends the built-in `midnight` base with
 * near-black cool-green grounds and a bright teal accent ramp (led by
 * `#2dd4bf`). The name is mood, not hue: where Jade's accent is jade-green
 * (`#50c878`), this theme runs teal on darker grounds, with quiet grain,
 * vignette and ambient atmosphere.
 *
 * @package Phlix\MysticJade
 * @since 1.0.0
 */
final class MysticJadePlugin implements LifecycleInterface, ThemeSourceInterface
{
    /**
     * Canonical provenance key for this source.
     *
     * The host keys the registry's provenance map on this, so re-enabling
     * REPLACES this plugin's themes instead of duplicating them, and disabling
     * removes exactly this id. Keep it constant across versions.
     */
    public const SOURCE_NAME = 'mystic-jade';

    /**
     * Nothing to do — the host registers the themes off the `instanceof`.
     *
     * @param ContainerInterface $container The host container (unused).
     */
    public function onEnable(ContainerInterface $container): void
    {
    }

    /**
     * Nothing to do — the host deregisters this source by name on disable.
     */
    public function onDisable(): void
    {
    }

    /**
     * A theme plugin subscribes to no events.
     *
     * @return array<class-string, string|callable> Always empty.
     */
    public function subscribedEvents(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function themeSourceName(): string
    {
        return self::SOURCE_NAME;
    }

    /**
     * @inheritDoc
     *
     * @return list<array<array-key, mixed>>
     */
    public function providedThemes(): array
    {
        return [
            [
                'id' => 'mystic-jade',
                'name' => 'Mystic Jade',
                'dark' => true,
                'extends' => 'midnight',
                'tokens' => [
                    // Accent ramp — one teal hue family. `--accent-text` is the
                    // foreground that sits on the dark elevated surfaces (an
                    // accent-tinted text color); text placed on top of a solid
                    // `--accent` fill uses `--text-on-accent` instead.
                    // `--accent-hover` and `--accent-text` intentionally share
                    // #5eead4 (the ramp's light step): hover brightens toward
                    // the same tint accent text already reads in. The alias is
                    // deliberate, not a copy-paste slip — any retune of either
                    // literal is a theme-value move and owner-gated.
                    // Theme identity [themes-038]: this ramp's hover/active
                    // steps were byte-identical with emerald-abyss's until
                    // 2026-12-28, when the owner ruled (phlix-themes::
                    // S-themes-016) that EMERALD ABYSS moves and this teal
                    // ramp is the canonical one — emerald rotated to a true
                    // emerald green (hue ~148), 24 degrees clear of this
                    // hue-172 teal. No value changes here; the two themes
                    // now separate beyond surface hue alone.
                    '--accent' => '#2dd4bf',
                    '--accent-hover' => '#5eead4',
                    '--accent-active' => '#14b8a6',
                    '--accent-soft' => 'rgba(45, 212, 191, 0.12)',
                    // Two-decimal alpha style per themes-044 (S-themes-009,
                    // 2026-12-28, citing DSYS-009); the value is unchanged.
                    '--accent-ring' => 'rgba(45, 212, 191, 0.60)',
                    '--accent-text' => '#5eead4',

                    // Background + elevation stack
                    '--bg' => '#030a08',
                    '--surface' => '#071210',
                    '--surface-2' => '#0e1f18',
                    '--surface-3' => '#152b22',
                    '--surface-glass' => 'rgba(7, 18, 16, 0.65)',
                    '--surface-glass-strong' => 'rgba(3, 10, 8, 0.85)',

                    // Text ramp
                    '--text' => '#e8f5f0',
                    '--text-muted' => '#9cb8ac',
                    '--text-subtle' => '#779889',
                    // Faintest tier. The themes-026 lift wave (S-themes-009,
                    // 2026-12-28, citing DSYS-006) raised this ink #668277 ->
                    // #6f8e82: the PAINTED --surface-2 placeholder pair
                    // (phlix-ui CommandPalette.vue) moved 4.09 -> 4.78:1,
                    // clearing AA, with the subtle>faint ramp intact
                    // (4.78 < 5.41 there). Raw --surface-3 (4.19:1) stays the
                    // stated never-painted exclusion in the twin.
                    '--text-faint' => '#6f8e82',
                    '--text-on-accent' => '#02100d',

                    // Borders — mystic-green hairlines; boundary law carried by the
                    // contrast twin tests/TokenContrastTest.php [S-themes-22].
                    // Measured on the seven graded grounds, --border sits
                    // 1.07..1.42:1 and --border-strong 1.53..2.04:1 — below WCAG 1.4.11's
                    // 3:1 non-text floor on every ground. phlix-ui paints the
                    // tiers as elevation seams (var(--border) rules,
                    // var(--border-strong) card and menu outlines) while its
                    // src/tokens/contrast.test.ts designates --border* as
                    // decoration; this palette keeps the hairline posture, the
                    // ramp stays strict (subtle < border < strong), and every
                    // sub-floor pair is stated as BOUNDARY_DEBT in the twin —
                    // an owner-gated 3:1 lift of --border-strong reddens that
                    // debt law into positive law the moment it lands.
                    '--border' => '#1a3028',
                    '--border-subtle' => '#101e19',
                    '--border-strong' => '#2a4a3c',

                    // Atmosphere
                    '--grain-opacity' => '0.035',
                    '--vignette' => 'rgba(0, 8, 5, 0.5)',
                    '--ambient' => 'rgba(45, 212, 191, 0.15)',

                    // Legacy `--color-*` aliases — only the ones the shipped SPA still reads
                    '--color-bg' => '#030a08',
                    '--color-surface' => '#071210',
                    '--color-text' => '#e8f5f0',
                    '--color-text-muted' => '#9cb8ac',
                    '--color-border' => '#1a3028',
                ],
            ],
        ];
    }
}
