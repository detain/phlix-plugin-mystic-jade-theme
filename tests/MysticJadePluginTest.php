<?php

declare(strict_types=1);

namespace Phlix\MysticJade\Tests;

use Phlix\MysticJade\MysticJadePlugin;
use Phlix\Shared\Plugin\LifecycleInterface;
use Phlix\Theming\ThemeSourceInterface;
use Phlix\Theming\ThemeTokenAllowlist;
use PHPUnit\Framework\TestCase;

final class MysticJadePluginTest extends TestCase
{
    private MysticJadePlugin $plugin;

    protected function setUp(): void
    {
        $this->plugin = new MysticJadePlugin();
    }

    public function testImplementsLifecycleInterface(): void
    {
        $this->assertInstanceOf(LifecycleInterface::class, $this->plugin);
    }

    public function testImplementsThemeSourceInterface(): void
    {
        $this->assertInstanceOf(ThemeSourceInterface::class, $this->plugin);
    }

    public function testThemeSourceNameReturnsCorrectValue(): void
    {
        $this->assertSame('mystic-jade', $this->plugin->themeSourceName());
    }

    public function testProvidedThemesReturnsExpectedStructure(): void
    {
        $themes = $this->plugin->providedThemes();

        // The outer list shape is guaranteed by the declared return type — a
        // runtime is_array() here could never fail. The contract that matters
        // is the payload structure asserted below.
        $this->assertCount(1, $themes);

        $theme = $themes[0];
        $this->assertArrayHasKey('id', $theme);
        $this->assertArrayHasKey('name', $theme);
        $this->assertArrayHasKey('dark', $theme);
        $this->assertArrayHasKey('extends', $theme);
        $this->assertArrayHasKey('tokens', $theme);

        $this->assertSame('mystic-jade', $theme['id']);
        $this->assertSame('Mystic Jade', $theme['name']);
        $this->assertTrue($theme['dark']);
        $this->assertSame('midnight', $theme['extends']);
    }

    public function testAllTokensAreValidCssValues(): void
    {
        $tokens = $this->tokensOfShippedTheme();

        foreach ($tokens as $token => $value) {
            $this->assertIsString($value, "Token {$token} must have a string value");
            $this->assertNotEmpty($value, "Token {$token} must not be empty");
            // Verify NO var() references - all values must be literal CSS values
            $this->assertStringNotContainsString('var(', $value, "Token {$token} must not contain var() references");
            $this->assertStringNotContainsString('url(', $value, "Token {$token} must not contain url() references");
            // The host grammar, not a substring denylist: ThemeTokenValidator
            // fails the ENTIRE enable on any value outside these narrow
            // productions, so the palette must live inside them. The mirror
            // underneath is the CI fallback; the agreement test binds it to
            // the real validator wherever the host is reachable.
            $this->assertTrue(
                self::hostGrammarAccepts($value),
                sprintf(
                    'Token "%s" value "%s" does not match the host grammar '
                    . '(#hex, rgb()/rgba()/hsl()/hsla() comma/slash-separated numerics, '
                    . 'bare number, px scalar, transparent, currentColor; <=%d chars).',
                    (string) $token,
                    $value,
                    self::MAX_VALUE_LENGTH
                )
            );
        }
    }

    public function testGrammarMirrorCarriesTeethOnTheKnownEscapeForms(): void
    {
        // Negative legs pinned against the mirror itself: if the regex is
        // ever loosened, this test reddens before the palette can ship an
        // enable-killing value green (the space-separated rgb() form is the
        // exact value class the weak substring-denylist test let through).
        foreach (self::grammarRejections() as $rejected) {
            $this->assertFalse(
                self::hostGrammarAccepts($rejected),
                sprintf('Grammar mirror must reject "%s" exactly as the host does', $rejected)
            );
        }
    }

    public function testGrammarMirrorAgreesWithTheHostValidatorWhereReachable(): void
    {
        // The value grammar still lives as a local mirror because the host
        // validator is not self-contained (its parse/read paths reference
        // server value classes), so a whole-file stub could not carry the
        // family parity law. What the mirror must never do is drift SILENTLY:
        // wherever the real ThemeTokenValidator is reachable — every estate
        // run, and any server-context checkout — both verdicts are compared
        // value by value, in both directions. On drift this reddens exactly
        // like the table parity pin above.
        $isSafeValue = $this->hostValidatorIsSafeValue();

        if ($isSafeValue === null) {
            $this->markTestSkipped(
                'Host ThemeTokenValidator not reachable from this checkout (isolated CI); '
                . 'the mirror and its known-escape teeth test remain in force here, and '
                . 'estate runs execute this agreement leg every time.'
            );
        }

        $acceptedForms = [
            '#fff',
            '#08070a',
            '#ffffffff',
            'rgb(255, 255, 255)',
            'rgba(120, 190, 255, 0.95)',
            'hsl(180, 50%, 45%)',
            'hsla(180, 50%, 45%, 0.5)',
            '0.05',
            '.5',
            '-0.2',
            '4px',
            'transparent',
            'currentColor',
        ];

        $probes = self::grammarRejections();
        foreach ($this->tokensOfShippedTheme() as $value) {
            if (is_string($value)) {
                $probes[] = $value;
            }
        }
        foreach ($acceptedForms as $accepted) {
            $probes[] = $accepted;
        }

        // Grammar-boundary probes: the fixed accepted/rejected sets above
        // only convict drift that flips a value they ALREADY contain, so the
        // corpus is anchored on the grammar boundaries themselves. The two
        // length probes derive from the mirror's OWN cap constant, which puts
        // a convicting value through the comparison under cap drift in EITHER
        // direction by construction (widened: the MAX_VALUE_LENGTH repeat is
        // too long for the host; narrowed: it becomes the host's boundary the
        // mirror now refuses). The rest sit just outside each accepted window
        // (1- and 2-argument colour functions, 2/5/7-digit hex), catching a
        // loosened argument quantifier or a widened hex alternative.
        foreach (
            [
            str_repeat('0', self::MAX_VALUE_LENGTH),
            str_repeat('0', self::MAX_VALUE_LENGTH - 1),
            'rgb(1,2)',
            'rgb(1)',
            '#ff',
            '#fffff',
            '#fffffff',
            ] as $boundaryProbe
        ) {
            $probes[] = $boundaryProbe;
        }

        foreach ($probes as $probe) {
            $hostVerdict = $isSafeValue($probe);
            $this->assertSame(
                $hostVerdict,
                self::hostGrammarAccepts($probe),
                sprintf(
                    'Grammar mirror and ThemeTokenValidator::isSafeValue() disagree on "%s"',
                    $probe
                )
            );
        }
    }

    public function testOnEnableDoesNotThrow(): void
    {
        $container = $this->createStub(\Psr\Container\ContainerInterface::class);

        $this->plugin->onEnable($container);

        // Real postcondition, not a tautology: enabling is a no-op on a resident
        // worker and must leave the registered theme payload intact.
        $this->assertCount(1, $this->plugin->providedThemes());
    }

    public function testOnDisableDoesNotThrow(): void
    {
        $this->plugin->onDisable();

        // Disabling must leave the source's identity intact so a later
        // re-enable can still resolve it — observable, unlike a tautology.
        $this->assertSame('mystic-jade', $this->plugin->themeSourceName());
    }

    public function testSubscribedEventsReturnsEmptyArray(): void
    {
        $events = $this->plugin->subscribedEvents();
        // Family standard [S-themes-19]: the empty map is pinned EXACTLY.
        $this->assertSame([], $events);
    }

    /**
     * [S-themes-19, finding phlix-themes-024] The ten `--color-*` aliases with
     * zero `var()` consumers in the shipped SPA, per the 2026-12-02 re-census
     * at phlix-ui `14eb7ca8` that split the S228 thirteen into ten dead and
     * three re-livened names. The live trio — `--color-primary`,
     * `--color-text-secondary` and `--color-error-bg` — gained consumers and is
     * deliberately NOT listed; ported from the sample reference law
     * (SampleThemePluginTest::DEAD_ALIASES). Setting a dead alias is a no-op
     * that only inflates the payload, so it stays forbidden here.
     *
     * @var list<string>
     */
    private const DEAD_ALIASES = [
        '--color-primary-hover',
        '--color-primary-active',
        '--color-text-subtle',
        '--color-surface-hover',
        '--color-surface-elevated',
        '--color-surface-active',
        '--color-border-subtle',
        '--color-success-bg',
        '--color-warning-bg',
        '--color-info-bg',
    ];

    /**
     * Ported family law [S-themes-19, finding phlix-themes-024]: no theme in
     * this payload may set a dead alias token.
     */
    public function testNoThemeSetsADeadColorAliasToken(): void
    {
        foreach ($this->plugin->providedThemes() as $payload) {
            $id = self::payloadString($payload['id'] ?? '?');
            $tokens = (array) ($payload['tokens'] ?? []);

            foreach (self::DEAD_ALIASES as $dead) {
                $this->assertArrayNotHasKey(
                    $dead,
                    $tokens,
                    "Theme {$id} sets {$dead}, which no shipped SPA rule reads."
                );
            }
        }
    }

    /** Longest accepted token value — the server's MAX_VALUE_LENGTH. */
    private const MAX_VALUE_LENGTH = 128;

    /** Bare colour keywords accepted by the host, compared lowercased. */
    private const HOST_VALUE_KEYWORDS = ['transparent', 'currentcolor'];

    /** `#rgb`, `#rgba`, `#rrggbb`, `#rrggbbaa` — the server's HEX_PATTERN. */
    private const HEX_PATTERN =
        '/^#(?:[0-9A-Fa-f]{3}|[0-9A-Fa-f]{4}|[0-9A-Fa-f]{6}|[0-9A-Fa-f]{8})\z/';

    /** A bare number (`0`, `0.05`, `.5`, `-0.2`) — the server's NUMBER_PATTERN. */
    private const NUMBER_PATTERN = '/^[+-]?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)\z/';

    /** A px scalar (`4px`, `0px`, `.5px`) — the server's PX_PATTERN. */
    private const PX_PATTERN = '/^[+-]?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)(?i:px)\z/';

    /** @var list<string>|null Memoised host-authoritative allowlist names. */
    private static ?array $tokenAllowlist = null;

    /** Which door the load came through, for the provenance pin. */
    private static string $tokenAllowlistProvenance = '';

    /**
     * Stamp of the host allowlist key set this repo's stub was ported from
     * [S-themes-002]: sha256 over the sorted token names (one per line),
     * plus the host file's last-commit date. A future host addition flips
     * the hash leg and reddens `testTheAllowlistStampPinsTheKeySet` — an
     * ordinary failing test naming the re-port duty — instead of throwing
     * at bootstrap load and ERRORing the whole suite.
     */
    private const TOKEN_STAMP_HASH =
        'd826aebf10de6e4acfb88307407a14f8a1704694aaf3baed1054626f677a3956';

    /** Host commit date (YYYY-MM-DD) of ThemeTokenAllowlist.php at that port. */
    private const TOKEN_STAMP_HOST_DATE = '2026-12-12';

    public function testEveryTokenNameIsOnTheHostAllowlist(): void
    {
        $tokens = $this->tokensOfShippedTheme();
        $allowlist = self::tokenAllowlist();

        foreach ($tokens as $token => $value) {
            $this->assertContains(
                (string) $token,
                $allowlist,
                sprintf(
                    'Token "%s" is not on the host allowlist (loaded via: %s); '
                    . 'ThemeSourceRegistry::register() matches keys against the exact, '
                    . 'case-sensitive set with in_array(..., true), so this name would '
                    . 'hard-fail the whole theme enable.',
                    (string) $token,
                    self::$tokenAllowlistProvenance
                )
            );
        }
    }

    public function testTheAllowlistIsHostDerivedWithProvenance(): void
    {
        // The transcription cure is only real if the load is honest: the
        // names must come from a named authority door, and what comes out
        // the other side must still look like the host's custom-property
        // vocabulary. (Membership itself is pinned per-token above; the
        // stub-vs-host byte law is its own test now, next door —
        // S-themes-002 retired the throw-at-load pin.)
        $allowlist = self::tokenAllowlist();

        $this->assertNotEmpty(
            self::$tokenAllowlistProvenance,
            'The allowlist load must record which authority it used'
        );
        $this->assertContains(
            '--accent',
            $allowlist,
            'Sanity anchor: every host-era allowlist carries --accent; its '
            . 'absence means the resolution loaded the wrong thing entirely.'
        );

        foreach ($allowlist as $name) {
            $this->assertStringStartsWith(
                '--',
                $name,
                'Host token names are CSS custom properties; a name without '
                . 'the -- prefix means the allowlist source is corrupt'
            );
        }
    }

    public function testTheAllowlistStampPinsTheKeySet(): void
    {
        // [S-themes-002] The key-set assertion the bootstrap used to throw
        // at load is an executable test pinned by a stamp: sha256 over the
        // sorted names of whatever the ladder loaded (host names wherever
        // the host is reachable, stub names in isolated CI) plus the host
        // file's commit date. A host addition or removal flips the hash
        // leg; a moved host file flips the date leg wherever git can read
        // it. Either way this reddens as a normal failing test that names
        // the re-port duty — stub, sibling repos, and both stamp constants
        // move together.
        $names = self::tokenAllowlist();
        sort($names);

        $this->assertSame(
            self::TOKEN_STAMP_HASH,
            hash('sha256', implode("\n", $names)),
            'Dev-stub stamp drift: the token-name set no longer matches '
            . 'the host key set ported at ' . self::TOKEN_STAMP_HOST_DATE
            . '. Re-port dev-stubs/ThemeTokenAllowlist.php from the host '
            . 'tip (phlix-server src/Theming/ThemeTokenAllowlist.php), '
            . 're-sync the stub in every theme plugin repo in the family '
            . '(S-themes-13 law), and bump TOKEN_STAMP_HASH and '
            . 'TOKEN_STAMP_HOST_DATE here to the new host set.'
        );

        $hostFile = self::hostTokenAllowlistFile();
        $hostDate = $hostFile === null ? null : self::hostFileCommitDate($hostFile);

        if ($hostDate !== null) {
            $this->assertSame(
                self::TOKEN_STAMP_HOST_DATE,
                $hostDate,
                'The host ThemeTokenAllowlist.php has moved past the stamp '
                . '(file ' . $hostFile . ', commit date ' . $hostDate . '), '
                . 'while the name set still matches — re-check the port '
                . 'against the host tip, confirm the stub is still faithful '
                . '(comment-only host edits are expected and travel '
                . 'nowhere), and bump TOKEN_STAMP_HOST_DATE here.'
            );
        }
    }

    public function testTheTokenStubIsCommentStrippedIdenticalToTheHost(): void
    {
        // The comparison the bootstrap used to throw at load (which ERRORed
        // every test in the suite before any assertion could name the
        // cause) is a test now. It is a pure text check, so it runs without
        // loading stub and host into one process. Where the host is not
        // reachable (isolated CI) the stamp test above still pins this
        // repo's stub key set, and this leg executes on every estate pass.
        $hostFile = self::hostTokenAllowlistFile();

        if ($hostFile === null) {
            $this->markTestSkipped(
                'Host ThemeTokenAllowlist not reachable from this checkout '
                . '(isolated CI); the stamp pin remains in force here and '
                . 'estate runs execute this parity leg every time.'
            );
        }

        $this->assertTrue(
            phlixThemeStubAssertParity(
                dirname(__DIR__) . '/dev-stubs/ThemeTokenAllowlist.php',
                $hostFile,
                'Phlix\\Theming\\ThemeTokenAllowlist'
            ),
            'Dev-stub drift: dev-stubs/ThemeTokenAllowlist.php is no longer '
            . 'byte-compatible (comments stripped) with the host contract in '
            . $hostFile . '. Re-port the stub from the host definition and '
            . 're-sync every theme plugin repo in the family '
            . '(S-themes-13 law), then bump the stamp constants.'
        );
    }

    public function testBootstrapPinnedEveryReachableStubWithoutDrift(): void
    {
        // The bootstrap records (never throws) comment-stripped parity for
        // the contract stubs it could pin at load — LifecycleInterface and
        // ThemeSourceInterface. An empty record is the green state; an
        // entry names the stale stub whose re-port duty the suite must not
        // run past.
        $drift = phlixThemeStubDrift();

        $this->assertSame(
            [],
            $drift,
            'Dev-stub drift recorded at bootstrap load: '
            . implode(
                '; ',
                array_map(
                    static fn (string $fqcn, string $file): string => $fqcn
                        . ' stale at ' . $file,
                    array_keys($drift),
                    $drift
                )
            )
            . '. Re-port each stub from its host definition and re-sync '
            . 'every theme plugin repo in the family (S-themes-13 law).'
        );
    }

    /**
     * The host's `ThemeTokenAllowlist.php` as a file path, or null when the
     * host is unreachable (isolated CI) or only this repo's stub has been
     * loaded into the process.
     */
    private static function hostTokenAllowlistFile(): ?string
    {
        $stubFile = dirname(__DIR__) . '/dev-stubs/ThemeTokenAllowlist.php';

        if (class_exists('Phlix\\Theming\\ThemeTokenAllowlist')) {
            $file = (new \ReflectionClass(
                'Phlix\\Theming\\ThemeTokenAllowlist'
            ))->getFileName();

            if (
                is_string($file)
                && realpath($file) !== realpath($stubFile)
            ) {
                return $file;
            }

            return null;
        }

        return self::hostThemingFile('ThemeTokenAllowlist.php');
    }

    /**
     * Last commit date (YYYY-MM-DD) of a file in its git work tree, or null
     * when git cannot answer (no work tree, no git binary).
     */
    private static function hostFileCommitDate(string $file): ?string
    {
        $out = shell_exec(sprintf(
            'git -C %s log -1 --format=%%cs -- %s 2>/dev/null',
            escapeshellarg(dirname($file)),
            escapeshellarg(basename($file))
        ));
        $date = trim((string) $out);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null;
    }

    /**
     * The host's token-name allowlist, resolved host-first (S-themes-18).
     *
     * Three doors, in order of authority — the same ladder
     * `tests/bootstrap.php` runs for the contract stubs:
     *
     *  1. an autoloadable `Phlix\Theming\ThemeTokenAllowlist` — a suite run
     *     inside a server checkout; the stub is parity-pinned against the
     *     reflection file name, then the host class answers;
     *  2. a `ThemeTokenAllowlist.php` reachable on disk — the estate-sibling
     *     `phlix-server` clone or this plugin installed under a server's
     *     `var/plugins/` tree. The host file is required directly (so the
     *     NAMES are the host's own) and the dev-stub's parity verdict is
     *     recorded against it — a stale stub reddens the stamp/parity
     *     tests instead of throwing here (S-themes-002);
     *  3. this repo's `dev-stubs/ThemeTokenAllowlist.php` — the isolated-CI
     *     door. Honest only because door 2 executes it into shape on every
     *     estate run, the same envelope the family's interface stubs accept.
     *
     * @return list<string>
     */
    private static function tokenAllowlist(): array
    {
        if (self::$tokenAllowlist !== null) {
            return self::$tokenAllowlist;
        }

        $stubFile = dirname(__DIR__) . '/dev-stubs/ThemeTokenAllowlist.php';
        $fqcn = 'Phlix\Theming\ThemeTokenAllowlist';

        if (class_exists($fqcn)) {
            $hostFile = (new \ReflectionClass($fqcn))->getFileName();
            if (is_string($hostFile)) {
                phlixThemeStubPin($stubFile, $hostFile, $fqcn);
            }
            $provenance = 'autoloaded host class';
        } else {
            $diskFile = self::hostThemingFile('ThemeTokenAllowlist.php');

            if ($diskFile !== null) {
                require_once $diskFile;
                phlixThemeStubPin($stubFile, $diskFile, $fqcn);
                $provenance = 'host source at ' . $diskFile;
            } else {
                require_once $stubFile;
                $provenance = 'dev-stub (host not reachable from this checkout)';
            }
        }

        $names = ThemeTokenAllowlist::all();

        self::$tokenAllowlist = $names;
        self::$tokenAllowlistProvenance = $provenance;

        return $names;
    }

    /**
     * A host Theming source file reachable from this checkout, or null.
     * Same candidate shapes as the bootstrap's stub-parity ladder.
     */
    private static function hostThemingFile(string $name): ?string
    {
        $candidates = [
            dirname(__DIR__, 2) . '/phlix-server/src/Theming/' . $name,
            dirname(__DIR__, 4) . '/src/Theming/' . $name,
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * The real `ThemeTokenValidator::isSafeValue()` as a string→bool
     * callable, or null when the host is unreachable (isolated CI).
     *
     * Reflection on a class-string keeps this honest at analysis time: the
     * validator is deliberately NOT stubbed (it is not self-contained, so a
     * code-identical stub is impossible and a subset stub could not carry
     * the family parity law), and phpstan must not be told it exists.
     */
    private function hostValidatorIsSafeValue(): ?callable
    {
        $fqcn = 'Phlix\Theming\ThemeTokenValidator';

        if (!class_exists($fqcn)) {
            $hostFile = self::hostThemingFile('ThemeTokenValidator.php');

            if ($hostFile === null) {
                return null;
            }

            // The host file's imports (InvalidThemeDefinition, TokenTheme)
            // resolve lazily — including it to reach the self-contained
            // isSafeValue() is runtime-safe without the rest of the server.
            require_once $hostFile;
        }

        $method = new \ReflectionMethod($fqcn, 'isSafeValue');

        return static function (string $value) use ($method): bool {
            $verdict = $method->invoke(null, $value);

            if (!is_bool($verdict)) {
                throw new \RuntimeException(
                    'ThemeTokenValidator::isSafeValue() returned a non-boolean verdict'
                );
            }

            return $verdict;
        };
    }

    /**
     * Value forms the host grammar refuses — each one green under the old
     * substring-only test, each one a hard enable-failure in production.
     *
     * @return list<string>
     */
    private static function grammarRejections(): array
    {
        return [
            'rgb(0 229 192 / 12%)',
            '#fff}body{background:url(evil.example)}',
            'var(--bg)',
            'url(x)',
            'calc(1px + 2em)',
            '#12345',
            'rgb(1, 2, 3, 4, 5)',
            str_repeat('0', self::MAX_VALUE_LENGTH + 1),
            'expression(alert(1))',
            'transparent; color: red',
        ];
    }

    /**
     * Whether a token VALUE satisfies the host grammar.
     *
     * Mirror of `Phlix\Theming\ThemeTokenValidator::isSafeValue()`
     * (phlix-server, src/Theming/ThemeTokenValidator.php) — same full-
     * string-anchored productions, same \z end anchor (a `$` would accept a
     * trailing newline), same literal-space-only interior whitespace, same
     * 128-char cap, same lowercased keyword set. Kept as a local copy because
     * the validator lives in the server package, not in this plugin's
     * autoload graph; the negative teeth test pins its shape and the
     * agreement test pins it to the host wherever the host is reachable
     * (S-themes-18 — the old silent-drift window is closed).
     */
    private static function hostGrammarAccepts(string $value): bool
    {
        $trimmed = trim($value);

        if ($trimmed === '' || strlen($trimmed) > self::MAX_VALUE_LENGTH) {
            return false;
        }

        if (in_array(strtolower($trimmed), self::HOST_VALUE_KEYWORDS, true)) {
            return true;
        }

        return preg_match(self::HEX_PATTERN, $trimmed) === 1
            || preg_match(self::functionPattern(), $trimmed) === 1
            || preg_match(self::NUMBER_PATTERN, $trimmed) === 1
            || preg_match(self::PX_PATTERN, $trimmed) === 1;
    }

    /**
     * The server's FUNCTION_PATTERN assembled from its ARGUMENT production.
     */
    private static function functionPattern(): string
    {
        $argument = '[+-]?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)(?:%|(?i:deg))?';

        return '/^(?i:rgba?|hsla?)\((?:[ ]*)'
            . $argument
            . '(?:(?:[ ]*)[,\/](?:[ ]*)' . $argument . '){2,3}(?:[ ]*)\)\z/';
    }

    /**
     * @return array<array-key, mixed>
     */
    private function tokensOfShippedTheme(): array
    {
        $themes = (new MysticJadePlugin())->providedThemes();
        $theme = $themes[0];
        $tokens = $theme['tokens'];
        $this->assertIsArray($tokens, 'Theme payload must carry a tokens map');

        return $tokens;
    }

    /**
     * Theme ids the host reserves for its own built-ins. A plugin claiming
     * one would silently replace a shipped theme, and the host's validator
     * rejects it — mirrored here so the mistake is caught before install.
     * Ported from the sample reference law [S-themes-004, finding
     * themes-012] (SampleThemePluginTest::RESERVED_IDS).
     *
     * @var list<string>
     */
    private const RESERVED_IDS = ['nocturne', 'daylight', 'midnight'];

    public function testThemeIdsAreUniqueSlugsAndNeverClaimABuiltIn(): void
    {
        $ids = [];
        foreach ($this->plugin->providedThemes() as $payload) {
            $id = $payload['id'] ?? null;
            $this->assertIsString($id, 'Every payload must carry a string id.');
            $ids[] = $id;
        }

        $this->assertSame($ids, array_values(array_unique($ids)));
        foreach ($ids as $id) {
            // The host validates the id with this shape and rejects the
            // built-in names outright; either mistake fails enable on the
            // host while local CI would stay green without this pin.
            $this->assertMatchesRegularExpression('/^[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?\z/', $id);
            $this->assertNotContains($id, self::RESERVED_IDS, "Theme id {$id} is reserved by the host.");
        }
    }

    /**
     * Extends-truth law [S-themes-004, finding themes-012]: every `extends`
     * must name a base that actually resolves — a host built-in id, or a
     * theme this same source ships. A dangling base passes the shape laws
     * yet leaves the client flattening a chain that never lands.
     */
    public function testEveryExtendsNamesAResolvableBase(): void
    {
        $own = [];
        foreach ($this->plugin->providedThemes() as $payload) {
            $id = $payload['id'] ?? null;
            $this->assertIsString($id);
            $own[] = $id;
        }

        foreach ($this->plugin->providedThemes() as $payload) {
            $id = $payload['id'] ?? null;
            $this->assertIsString($id);
            $extends = $payload['extends'] ?? null;
            $this->assertIsString($extends, "Theme {$id} must name a base.");
            $this->assertTrue(
                in_array($extends, self::RESERVED_IDS, true) || in_array($extends, $own, true),
                "Theme {$id} extends '{$extends}', which is neither a host built-in id nor a theme this source ships."
            );
        }
    }

    /**
     * [S-themes-19, finding phlix-themes-025] README <-> providedThemes()
     * drift guard: the README palette is the user-facing colour contract, so
     * every colour it documents must exist in a shipped payload. Table rows
     * pairing a backticked `--token` cell with a backticked colour are bound
     * to that token (PAIR law); label-form rows bind their first lone-colour
     * cell to ANY payload value (MEMBERSHIP law); token-led bullets and
     * `--...` prose lines pair each token with its first following colour,
     * and a colour leading a token-free line is membership-checked (the rest
     * of such a line is scoping prose and never parsed). Every other column
     * is documentation prose and deliberately untouched. Each shipped theme
     * id and every `--color-*` token name must appear in the README text.
     * The count floors are the coverage measured 2026-12-10: additions to
     * the palette tables stay free, deletions go loud.
     */
    public function testTheReadmePaletteMatchesTheShippedPayload(): void
    {
        $path = __DIR__ . '/../README.md';
        $this->assertFileExists($path);
        $readme = (string) file_get_contents($path);

        $tokenValues = [];
        $allValues = [];
        foreach ($this->plugin->providedThemes() as $payload) {
            $id = self::payloadString($payload['id'] ?? '?');
            $this->assertStringContainsString(
                $id,
                $readme,
                "Theme id {$id} is not named in the README."
            );
            foreach ((array) ($payload['tokens'] ?? []) as $key => $value) {
                $token = strtolower((string) $key);
                $colour = strtolower(self::payloadString($value));
                $tokenValues[$token][$colour] = true;
                $allValues[$colour] = true;
            }
        }

        $colourPattern = '(?:#[0-9a-fA-F]{3,8}|rgba\([0-9.,\s]*\)'
            . '|hsla\([0-9.,%\s]*\)|[01]\.\d+)';
        $failures = [];
        $pairs = 0;
        $memberships = 0;

        $scanInline = static function (string $line) use (
            &$pairs,
            &$memberships,
            &$failures,
            $colourPattern,
            $tokenValues,
            $allValues
        ): void {
            $cellPattern = '/`(--[a-z0-9-]+)`|`(' . $colourPattern . ')`/';
            if (preg_match_all($cellPattern, $line, $cells, PREG_SET_ORDER) < 1) {
                return;
            }

            $pending = null;
            $sawToken = false;
            foreach ($cells as $cell) {
                if (($cell[1] ?? '') !== '') {
                    $pending = strtolower($cell[1]);
                    $sawToken = true;
                } elseif (($cell[2] ?? '') !== '') {
                    $value = strtolower($cell[2]);
                    if ($pending !== null) {
                        if (!isset($tokenValues[$pending][$value])) {
                            $failures[] = "line pairs {$pending} with {$value},"
                                . ' which no shipped payload sets for it';
                        }
                        ++$pairs;
                        $pending = null;
                    } elseif (!$sawToken) {
                        if (!isset($allValues[$value])) {
                            $failures[] = "line documents {$value},"
                                . ' which no shipped payload sets';
                        }
                        ++$memberships;
                        return;
                    }
                }
            }
        };

        foreach (explode("\n", $readme) as $line) {
            $trimmed = trim($line);
            if (str_starts_with($trimmed, '|')) {
                $cells = array_map('trim', explode('|', $trimmed));
                $cellCount = count($cells);
                $paired = false;
                for ($i = 0; $i + 1 < $cellCount; ++$i) {
                    $tokenPattern = '/^`--[a-z0-9-]+`$/';
                    $valuePattern = '/`(' . $colourPattern . ')`/';
                    if (
                        preg_match($tokenPattern, $cells[$i]) === 1
                        && preg_match($valuePattern, $cells[$i + 1], $hit) === 1
                    ) {
                        $token = strtolower(trim($cells[$i], '`'));
                        $value = strtolower($hit[1]);
                        if (!isset($tokenValues[$token][$value])) {
                            $failures[] = "table row pairs {$token} with {$value},"
                                . ' which no shipped payload sets for it';
                        }
                        ++$pairs;
                        $paired = true;
                        break;
                    }
                }
                if (!$paired) {
                    for ($i = 1; $i < $cellCount; ++$i) {
                        $lonePattern = '/^`(' . $colourPattern . ')`$/';
                        if (preg_match($lonePattern, $cells[$i], $hit) === 1) {
                            $value = strtolower($hit[1]);
                            if (!isset($allValues[$value])) {
                                $failures[] = "table row documents {$value},"
                                    . ' which no shipped payload sets';
                            }
                            ++$memberships;
                            break;
                        }
                    }
                }
            } elseif (
                str_starts_with($trimmed, '- ')
                || str_starts_with($trimmed, '* ')
                || str_starts_with($trimmed, '`--')
            ) {
                $scanInline($trimmed);
            }
        }

        foreach (array_keys($tokenValues) as $token) {
            if (str_starts_with($token, '--color-')) {
                $this->assertStringContainsString(
                    $token,
                    $readme,
                    "Shipped alias token {$token} is not named in the README."
                );
            }
        }

        $this->assertSame(
            [],
            $failures,
            "README palette drifted from providedThemes():\n  - "
                . implode("\n  - ", $failures)
        );

        $this->assertGreaterThanOrEqual(
            31,
            $pairs,
            'README paired-value coverage fell below the measured floor'
                . ' (31): silently dropping palette rows is what this'
                . ' guard exists to catch.'
        );
    }

    /**
     * Type-safe scalar stringifier for payload-derived assertion context.
     *
     * PHPStan 2.4.0 (carried by the 2026-12-16 "updated libs" lock bump)
     * convicts `(string)` casts on mixed (cast.string). The theme payloads
     * carry literal strings, so a non-scalar here can only mean payload
     * drift - reported by type name instead of crashing the cast. Replaces
     * the three mixed casts convicted on this repo's tests/ analysis path.
     */
    private static function payloadString(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        return is_scalar($value) ? (string) $value : get_debug_type($value);
    }
}
