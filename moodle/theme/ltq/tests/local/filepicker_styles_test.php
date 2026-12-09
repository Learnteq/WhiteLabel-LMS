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
 * The name of the chosen file in the file picker of forms is underlined in light and dark mode (OP-7.Z17, axe
 * link-in-text-block, WCAG 1.4.1): theme_ltq 0.3.1.
 *
 * The core renders the name as a link inside .filepicker-container (core_renderer::render_file_picker()) and, after an
 * upload, inside .filepicker-filename (lib/form/filepicker.js). Boost sets text-decoration: none on every link.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(scss::class)]
final class filepicker_styles_test extends \advanced_testcase {
    /** @var string[] Selectors of the link with the file name. */
    private const SELECTORS = ['.filepicker-container > a', '.filepicker-filename > a'];

    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        parent::tearDown();
    }

    /**
     * Rules of a stylesheet without comments: selector list and declarations.
     *
     * @param string $css CSS.
     * @return array<int, array{0: string[], 1: string}>
     */
    private static function rules(string $css): array {
        $css = preg_replace('~/\*.*?\*/~s', '', $css);
        preg_match_all('~([^{}]+)\{([^{}]*)\}~', $css, $matches, PREG_SET_ORDER);
        $rules = [];
        foreach ($matches as $match) {
            $selectors = array_map(fn($s) => preg_replace('~\s+~', ' ', trim($s)), explode(',', $match[1]));
            $rules[] = [$selectors, $match[2]];
        }
        return $rules;
    }

    /**
     * The partial base, compiled on every branch, holds the rule without colour mode prefix, so it applies in light
     * and dark mode.
     */
    public function test_rule_in_base_partial(): void {
        foreach ([false, true] as $core) {
            compat::override_for_testing(['corecolourmode' => $core, 'reactdesignsystem' => $core]);
            $this->assertContains('base', scss::partials());
        }
        $base = file_get_contents(dirname(__DIR__, 2) . '/scss/ltq/_base.scss');
        $this->assertMatchesRegularExpression(
            '~\.filepicker-container > a,\s*\.filepicker-filename > a \{\s*text-decoration: underline;\s*\}~',
            $base
        );
    }

    /**
     * In the compiled CSS of the running branch the rule exists and no other rule on the file picker or in dark mode
     * removes the underline of links; with a class it is more specific than the rule a of Boost.
     */
    public function test_compiled_css(): void {
        $theme = \theme_config::load('ltq');
        $method = new \ReflectionMethod($theme, 'get_css_content_from_scss');
        $rules = self::rules((string) $method->invoke($theme, false));
        $found = [];
        foreach ($rules as [$selectors, $body]) {
            if (!preg_match('~text-decoration(-line)?\s*:\s*([^;]+)~', $body, $match)) {
                continue;
            }
            $value = trim($match[2]);
            foreach ($selectors as $selector) {
                if (in_array($selector, self::SELECTORS, true) && $value === 'underline') {
                    $found[$selector] = true;
                    continue;
                }
                if (str_contains($selector, 'filepicker')) {
                    $this->fail("{$selector} sets text-decoration: {$value}");
                }
                if (str_starts_with($selector, '[data-bs-theme="dark"]') && preg_match('~ a$~', $selector)) {
                    $this->assertNotSame('none', $value, $selector);
                }
            }
        }
        $this->assertSame(array_fill_keys(self::SELECTORS, true), $found);
    }
}
