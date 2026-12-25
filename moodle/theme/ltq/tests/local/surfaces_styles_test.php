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

namespace theme_ltq\local;

/**
 * Surfaces of theme_ltq 0.4.0: one canvas, hairline depth, covers from the brand colour, refined controls.
 *
 * Checks the place of the partial, that only tokens set colours, that the covers replace only the generated patterns
 * of the core and that the fixes for contrast found with axe stay in the compiled CSS of the running branch.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(scss::class)]
final class surfaces_styles_test extends \advanced_testcase {
    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Source of the partial without comments.
     *
     * @return string
     */
    private static function source(): string {
        $scss = file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_surfaces.scss');
        $scss = preg_replace('~/\*.*?\*/~s', '', $scss);
        return preg_replace('~^\s*//.*$~m', '', $scss);
    }

    /**
     * Rules of the compiled CSS of the running branch: selector list and declarations.
     *
     * @return array<int, array{0: string[], 1: string}>
     */
    private static function compiled_rules(): array {
        $theme = \theme_config::load('ltq');
        $method = new \ReflectionMethod($theme, 'get_css_content_from_scss');
        $css = preg_replace('~/\*.*?\*/~s', '', (string) $method->invoke($theme, false));
        preg_match_all('~([^{}]+)\{([^{}]*)\}~', $css, $matches, PREG_SET_ORDER);
        $rules = [];
        foreach ($matches as $match) {
            $selectors = array_map(fn($s) => preg_replace('~\s+~', ' ', trim($s)), explode(',', $match[1]));
            $rules[] = [$selectors, $match[2]];
        }
        return $rules;
    }

    /**
     * The partial follows course and precedes responsive and motion, with and without the colour mode of the core.
     */
    public function test_partial_order(): void {
        foreach ([false, true] as $core) {
            compat::override_for_testing(['corecolourmode' => $core, 'reactdesignsystem' => $core]);
            $partials = scss::partials();
            $this->assertContains('surfaces', $partials);
            $this->assertGreaterThan(array_search('course', $partials), array_search('surfaces', $partials));
            $this->assertLessThan(array_search('responsive', $partials), array_search('surfaces', $partials));
            $this->assertLessThan(array_search('motion', $partials), array_search('surfaces', $partials));
        }
    }

    /**
     * Colours come from tokens only, so tenant colour, both colour modes and high contrast keep working.
     */
    public function test_colours_from_tokens_only(): void {
        $source = self::source();
        $this->assertDoesNotMatchRegularExpression('~#[0-9a-fA-F]{3,8}\b~', $source);
        $this->assertDoesNotMatchRegularExpression('~\b(rgb|rgba|hsl|hsla)\(~', $source);
        $this->assertDoesNotMatchRegularExpression('~font-family\s*:~', $source);
    }

    /**
     * !important appears only where an inline style or a utility class of Boost (with !important) has to be outranked:
     * the covers (inline style of the generated pattern), the top bar (bg-body), the card deck (mb-*) and the second
     * logo of the login form (d-flex).
     */
    public function test_important_only_for_covers(): void {
        preg_match_all('~([a-z-]+)\s*:[^;{}]*!important~', self::source(), $matches);
        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $property) {
            $this->assertContains(
                $property,
                ['background-image', 'background-size', 'background-color', 'margin-block-end', 'display']
            );
        }
    }

    /**
     * The covers replace only the generated SVG patterns of the core; uploaded course images stay.
     */
    public function test_covers_only_replace_generated_patterns(): void {
        foreach (self::compiled_rules() as [$selectors, $body]) {
            if (!str_contains($body, '--ltq-cover-')) {
                continue;
            }
            foreach ($selectors as $selector) {
                $this->assertTrue(
                    str_contains($selector, '[style*="data:image/svg"]') || $selector === '.ltq-course-cover',
                    $selector
                );
            }
        }
    }

    /**
     * Contrast fixes: the current item of the course index uses the heading colour on the selected surface and
     * outranks the dark rule with the id; the branding link of the editor keeps dark text in dark mode only where the
     * skin of the editor stays light, that is without the colour mode of the core.
     */
    public function test_contrast_fixes_compiled(): void {
        $found = ['pageitem' => false, 'tox' => false];
        foreach (self::compiled_rules() as [$selectors, $body]) {
            foreach ($selectors as $selector) {
                if ($selector === '[data-bs-theme] #course-index .courseindex-item.pageitem a') {
                    $this->assertStringContainsString('var(--ltq-color-text-heading)', $body);
                    $found['pageitem'] = true;
                }
                if (str_starts_with($selector, '[data-bs-theme="dark"] .tox .tox-statusbar__branding a:not(.btn)')) {
                    $this->assertStringContainsString('var(--ltq-g-color-neutral-700)', $body);
                    $found['tox'] = true;
                }
            }
        }
        $this->assertSame(['pageitem' => true, 'tox' => !compat::has_core_colour_mode()], $found);
    }

    /**
     * Polish of the surfaces: content and secondary navigation lie on the canvas, the login page shows one logo,
     * underlined links and one password field, and the images of the empty states keep the fixed height of the core.
     */
    public function test_polish_rules_compiled(): void {
        $expected = [
            '#region-main' => 'background-color:var(--ltq-canvas)',
            '.secondary-navigation .navigation' => 'background-color:var(--ltq-canvas)',
            '.ltq-login__main:has(.ltq-brand__logo) #loginlogo' => 'display:none!important',
            '.ltq-login .login-container a:not(.btn)' => 'text-decoration:underline',
            '.ltq-login .login-form .toggle-sensitive-wrapper .toggle-sensitive-btn' => 'background-color:var(--ltq-input-bg)',
            '#region-main img:not([class*=empty-placeholder-image])' => 'block-size:auto',
            '.ltq-table-region' => 'position:relative',
            '#adminsettings .form-setting .defaultsnext' => 'max-inline-size:100%',
            '[data-bs-theme=dark] #page-admin-plugins #plugins-control-panel .uninstall a'
                => 'color:var(--ltq-color-feedback-danger-text)',
        ];
        $found = [];
        foreach (self::compiled_rules() as [$selectors, $body]) {
            $body = preg_replace('~\s+~', '', $body);
            foreach ($selectors as $selector) {
                $selector = str_replace('"', '', $selector);
                if (isset($expected[$selector]) && str_contains($body, $expected[$selector])) {
                    $found[$selector] = true;
                }
                // The automatic height must not reach the images of the empty states again.
                if ($selector === '#region-main img') {
                    $this->assertStringNotContainsString('block-size:auto', $body);
                }
            }
        }
        $this->assertSame(array_keys($expected), array_keys(array_intersect_key($expected, $found)));
    }

    /**
     * In forced colours the borders return where the soft shadow carried the edge of a surface.
     */
    public function test_forced_colours(): void {
        $this->assertMatchesRegularExpression('~@media \(forced-colors: active\)~', self::source());
    }
}
