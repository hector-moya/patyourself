<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Every custom property the app's screens read must be declared where those
 * screens can reach it.
 *
 * `patyourself.css` styles Today, Loops, Progress and the record with the
 * design system's semantic tokens, and for months it declared them only inside
 * `.py-shell, .py-landing, .py-host` — wrappers no Inertia screen renders in.
 * A `var()` that names nothing is not an error anywhere: the browser drops the
 * declaration and the property falls back, so a held occasion drew transparent,
 * pills were square and focus rings had no colour, with every test green and
 * jsdom unable to see any of it. This is the guard that would have said so.
 *
 * A pure read of the two stylesheets, in the style of CompanionContentTest. A
 * declaration counts as reachable unless every selector of its rule is scoped
 * to one of the wrappers; a usage is checked unless every selector of its rule
 * is scoped to one, since those rules only ever render inside the wrapper that
 * declares the token.
 */
class DesignTokensTest extends TestCase
{
    /**
     * The wrappers the design system's own token block is scoped to.
     *
     * @var list<string>
     */
    private const WRAPPERS = ['.py-shell', '.py-landing', '.py-host'];

    /**
     * Tokens the stylesheets read but do not declare, each with who does.
     *
     * Tailwind v4's default theme supplies the first group as custom properties
     * on `:root`; all of them were confirmed resolving on a live screen. The
     * last is set inline by the markup that uses it, and every read of it
     * carries a fallback.
     *
     * @var array<string, string>
     */
    private const PROVIDED_ELSEWHERE = [
        '--ease-out' => 'Tailwind default theme',
        '--ease-in-out' => 'Tailwind default theme',
        '--shadow-xs' => 'Tailwind default theme',
        '--shadow-sm' => 'Tailwind default theme',
        '--shadow-md' => 'Tailwind default theme',
        '--radius-xs' => 'Tailwind default theme',
        '--text-base' => 'Tailwind default theme',
        '--text-lg' => 'Tailwind default theme',
        '--text-2xl' => 'Tailwind default theme',
        '--text-3xl' => 'Tailwind default theme',
        '--text-4xl' => 'Tailwind default theme',
        '--leading-tight' => 'Tailwind default theme',
        '--leading-snug' => 'Tailwind default theme',
        '--leading-normal' => 'Tailwind default theme',
        '--tracking-tight' => 'Tailwind default theme',
        '--accent-line' => 'set inline by pages/loops/index.tsx, always read with a fallback',
    ];

    public function test_every_token_a_screen_reads_is_declared_where_it_can_reach_it(): void
    {
        $declared = [];
        $read = [];

        foreach (['app.css', 'patyourself.css'] as $file) {
            foreach ($this->rules($file) as [$selectors, $body]) {
                $scoped = $this->everySelectorScoped($selectors);

                if (! $scoped) {
                    preg_match_all('/(--[a-z0-9-]+)\s*:/', $body, $declarations);

                    foreach ($declarations[1] as $name) {
                        $declared[$name] = true;
                    }

                    preg_match_all('/var\(\s*(--[a-z0-9-]+)/', $body, $usages);

                    foreach ($usages[1] as $name) {
                        $read[$name][] = "{$file}: {$selectors}";
                    }
                }
            }
        }

        $this->assertNotEmpty($read, 'no var() reads were found, so the parser is broken');

        $missing = [];

        foreach ($read as $name => $where) {
            if (! isset($declared[$name]) && ! array_key_exists($name, self::PROVIDED_ELSEWHERE)) {
                $missing[] = "{$name} (read by {$where[0]})";
            }
        }

        $this->assertSame([], $missing, 'read by a screen and declared nowhere it can reach');
    }

    /**
     * The rules of one stylesheet as [selector list, body] pairs, flattened out
     * of any at-rule that nests them (`@media`, `@layer`). An at-rule's own name
     * is not a selector, so a nested rule keeps only its own. `@theme` is the
     * exception: its body is declarations, not rules, and Tailwind emits them
     * on :root.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function rules(string $file): array
    {
        $css = (string) file_get_contents(__DIR__.'/../../resources/css/'.$file);
        // Before comments: `@source '…/views/*.blade.php'` contains a `/*` that
        // the comment pattern would read as an opener, swallowing `@theme`.
        $css = (string) preg_replace('/^@(import|source)\b[^\n]*$/m', '', $css);
        $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);

        $rules = [];
        $stack = [];
        $buffer = '';

        foreach (str_split($css) as $char) {
            if ($char === '{') {
                $stack[] = trim($buffer);
                $buffer = '';
            } elseif ($char === '}') {
                $selectors = array_pop($stack) ?? '';

                if (str_starts_with($selectors, '@theme')) {
                    // Tailwind emits `@theme`'s own declarations on :root.
                    $rules[] = [':root', $buffer];
                } elseif ($selectors !== '' && ! str_starts_with($selectors, '@')) {
                    $rules[] = [$selectors, $buffer];
                }

                $buffer = '';
            } elseif ($char === ';' && $stack === []) {
                $buffer = '';
            } else {
                $buffer .= $char;
            }
        }

        return $rules;
    }

    /**
     * Whether every selector in a comma-separated list sits inside one of the
     * design system's wrappers.
     */
    private function everySelectorScoped(string $selectors): bool
    {
        foreach (explode(',', $selectors) as $selector) {
            $inside = false;

            foreach (self::WRAPPERS as $wrapper) {
                if (str_contains($selector, $wrapper)) {
                    $inside = true;
                }
            }

            if (! $inside) {
                return false;
            }
        }

        return true;
    }
}
