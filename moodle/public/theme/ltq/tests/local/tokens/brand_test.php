<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace theme_ltq\local\tokens;

/**
 * Tests of the brand layer: contrast check and correction of the brand colour (US-E15-001 AK2).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(brand::class)]
final class brand_test extends \basic_testcase {
    /**
     * A conformant colour needs no correction and becomes the main action in light mode.
     */
    public function test_conformant_colour_unchanged(): void {
        $result = (new brand())->compute('#0b5cad');
        $this->assertTrue($result['ok']);
        $this->assertSame([], $result['adjustments']);
        $this->assertSame('#0b5cad', $result['conformant']['light']);
        $this->assertStringContainsString('--ltq-color-action-primary-bg: var(--ltq-g-color-primary-', $result['css']);
    }

    /**
     * A light brand colour is moved to the nearest conformant step, like the design build (brand Corvana).
     */
    public function test_failing_colour_corrected_to_next_step(): void {
        $result = (new brand())->compute('#f06418');
        $this->assertTrue($result['ok']);
        $this->assertSame('#bf4a00', $result['conformant']['light']);
        $moves = array_map(fn($a) => $a['mode'] . ':' . $a['token'] . ':' . $a['from'] . '>' . $a['to'], $result['adjustments']);
        $this->assertSame([
            'light:semantic.color.action.primary.bg:500>600',
            'light:semantic.color.action.primary.bg-hover:600>700',
            'light:semantic.color.action.primary.bg-active:700>800',
        ], $moves);
        foreach ($result['results'] as $r) {
            $this->assertTrue($r['ok'], "{$r['mode']} {$r['fg']} on {$r['bg']}");
            $this->assertGreaterThanOrEqual($r['min'] - 1e-9, $r['ratio']);
        }
    }

    /**
     * Every pair of every mode passes for a range of colours, including very light and very dark ones.
     *
     * @param string $colour Brand colour.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('colours_provider')]
    public function test_all_pairs_pass_after_correction(string $colour): void {
        $result = (new brand())->compute($colour);
        $this->assertTrue($result['ok'], $colour);
        $this->assertSame([], $result['fails']);
        $this->assertCount(92 * count(model::CHECK_MODES), $result['results']);
        $this->assertContains('high-contrast', array_unique(array_column($result['results'], 'mode')));
        $this->assertGreaterThanOrEqual(4.5, color::contrast('#ffffff', $result['conformant']['light']));
    }

    /**
     * Brand colours.
     *
     * @return array
     */
    public static function colours_provider(): array {
        return [
            'yellow' => ['#ffff00'],
            'light grey' => ['#eeeeee'],
            'navy' => ['#001133'],
            'black' => ['#000000'],
            'green' => ['#2a7d6f'],
            'short form' => ['#c00'],
        ];
    }

    /**
     * The layer contains custom properties only and a dark block.
     */
    public function test_css_contains_custom_properties_only(): void {
        $css = (new brand())->compute('#f06418')['css'];
        $this->assertStringContainsString(':root {', $css);
        $this->assertStringContainsString(generator::DARK_SELECTOR . ' {', $css);
        foreach (preg_split('/\R/', trim($css)) as $line) {
            $line = trim($line);
            if ($line === '' || str_ends_with($line, '{') || $line === '}') {
                continue;
            }
            $this->assertMatchesRegularExpression('/^--[a-z0-9-]+: [^;{}]+;$/', $line);
        }
        $this->assertLessThan(4096, strlen(gzencode($css, 9)), 'Brand layer budget 4 KB gzip');
    }

    /**
     * Invalid input is rejected.
     */
    public function test_invalid_colour_rejected(): void {
        $this->expectException(\InvalidArgumentException::class);
        (new brand())->compute('#12345G');
    }

    /**
     * Same acceptance and the same corrections as the token build of the design system, high contrast included
     * (QA-T0.1.0-015). Expected values recorded with design/tools/build-tokens.mjs for brand files of these colours.
     *
     * @param string $colour Brand colour.
     * @param bool $ok Whether the token build accepts the colour.
     * @param array $adjustments Adjustments of the token build: mode, token, from step, to step.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('parity_provider')]
    public function test_parity_with_token_build(string $colour, bool $ok, array $adjustments): void {
        $result = (new brand())->compute($colour);
        $this->assertSame($ok, $result['ok']);
        $this->assertSame($adjustments, array_map(
            fn(array $a): array => [$a['mode'], $a['token'], $a['from'], $a['to']],
            $result['adjustments']
        ));
    }

    /**
     * Results of design/tools/build-tokens.mjs.
     *
     * @return array
     */
    public static function parity_provider(): array {
        return [
            '#00a3a3' => ['#00a3a3', true, [
                ['light', 'semantic.color.action.primary.bg', '500', '600'],
                ['light', 'semantic.color.action.primary.bg-hover', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-active', '700', '800'],
                ['light', 'semantic.color.action.primary.bg', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-hover', '700', '800'],
                ['light', 'semantic.color.action.primary.bg-active', '800', '900'],
                ['light', 'semantic.color.action.primary.bg', '700', '800'],
                ['light', 'semantic.color.action.primary.bg-hover', '800', '900'],
                ['light', 'semantic.color.action.primary.bg-active', '900', '950'],
            ]],
            '#00bcd4' => ['#00bcd4', true, [
                ['light', 'semantic.color.action.primary.bg', '400', '500'],
                ['light', 'semantic.color.action.primary.bg-hover', '500', '600'],
                ['light', 'semantic.color.action.primary.bg-active', '600', '700'],
                ['light', 'semantic.color.action.primary.bg', '500', '600'],
                ['light', 'semantic.color.action.primary.bg-hover', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-active', '700', '800'],
                ['light', 'semantic.color.action.primary.bg', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-hover', '700', '800'],
                ['light', 'semantic.color.action.primary.bg-active', '800', '900'],
                ['light', 'semantic.color.action.primary.bg', '700', '800'],
                ['light', 'semantic.color.action.primary.bg-hover', '800', '900'],
                ['light', 'semantic.color.action.primary.bg-active', '900', '950'],
                ['light', 'semantic.color.action.primary.bg', '800', '900'],
                ['light', 'semantic.color.action.primary.bg-hover', '900', '950'],
                ['light', 'semantic.color.action.primary.bg-active', '950', '950'],
            ]],
            '#0b5cad' => ['#0b5cad', true, []],
            '#2e7d32' => ['#2e7d32', true, []],
            '#4164ed' => ['#4164ed', true, []],
            '#7a3cff' => ['#7a3cff', true, []],
            '#9e9e9e' => ['#9e9e9e', true, [
                ['light', 'semantic.color.action.primary.bg', '400', '500'],
                ['light', 'semantic.color.action.primary.bg-hover', '500', '600'],
                ['light', 'semantic.color.action.primary.bg-active', '600', '700'],
                ['light', 'semantic.color.action.primary.bg', '500', '600'],
                ['light', 'semantic.color.action.primary.bg-hover', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-active', '700', '800'],
                ['light', 'semantic.color.action.primary.bg', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-hover', '700', '800'],
                ['light', 'semantic.color.action.primary.bg-active', '800', '900'],
                ['light', 'semantic.color.action.primary.bg', '700', '800'],
                ['light', 'semantic.color.action.primary.bg-hover', '800', '900'],
                ['light', 'semantic.color.action.primary.bg-active', '900', '950'],
            ]],
            '#d81b60' => ['#d81b60', true, []],
            '#f06418' => ['#f06418', true, [
                ['light', 'semantic.color.action.primary.bg', '500', '600'],
                ['light', 'semantic.color.action.primary.bg-hover', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-active', '700', '800'],
            ]],
            '#ffd400' => ['#ffd400', true, [
                ['light', 'semantic.color.action.primary.bg', '200', '300'],
                ['light', 'semantic.color.action.primary.bg-hover', '300', '400'],
                ['light', 'semantic.color.action.primary.bg-active', '400', '500'],
                ['light', 'semantic.color.action.primary.bg', '300', '400'],
                ['light', 'semantic.color.action.primary.bg-hover', '400', '500'],
                ['light', 'semantic.color.action.primary.bg-active', '500', '600'],
                ['light', 'semantic.color.action.primary.bg', '400', '500'],
                ['light', 'semantic.color.action.primary.bg-hover', '500', '600'],
                ['light', 'semantic.color.action.primary.bg-active', '600', '700'],
                ['light', 'semantic.color.action.primary.bg', '500', '600'],
                ['light', 'semantic.color.action.primary.bg-hover', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-active', '700', '800'],
                ['light', 'semantic.color.action.primary.bg', '600', '700'],
                ['light', 'semantic.color.action.primary.bg-hover', '700', '800'],
                ['light', 'semantic.color.action.primary.bg-active', '800', '900'],
            ]],
        ];
    }
}
