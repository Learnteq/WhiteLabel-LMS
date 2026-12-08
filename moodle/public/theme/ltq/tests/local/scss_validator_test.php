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
 * Tests of the SCSS validation with fallback (US-E12-015).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(scss_validator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(scss::class)]
final class scss_validator_test extends \advanced_testcase {
    /**
     * Empty and valid code passes the parse step.
     */
    public function test_valid_code(): void {
        $validator = new scss_validator();
        $this->assertNull($validator->validate('', false));
        $this->assertNull($validator->validate('.ltq-x { color: var(--ltq-color-text-default); }', false));
    }

    /**
     * A syntax error is rejected with its line number.
     */
    public function test_syntax_error_rejected_with_line(): void {
        $error = (new scss_validator())->validate(".a {\n  color: red;\n.b { color: blue; }\n", false);
        $this->assertNotNull($error);
        $this->assertStringContainsString(get_string('customscssinvalid', 'theme_ltq', ''), $error);
        $this->assertMatchesRegularExpression('/line:? \d+/', $error);
    }

    /**
     * The staging run compiles the whole theme: theme variables and mixins are known, unknown ones are rejected.
     */
    public function test_staging_compilation(): void {
        $this->resetAfterTest();
        $validator = new scss_validator();
        $code = '.ltq-x { color: $primary; @include media-breakpoint-up(md) { margin: 0; } }';
        $this->assertNull($validator->compile_staging($code));
        $error = $validator->validate(".ltq-x {\n  color: \$doesnotexist;\n}\n");
        $this->assertNotNull($error);
        $this->assertStringContainsString('doesnotexist', $error);
        $this->assertStringContainsString('line: 2', $error);
    }

    /**
     * Invalid code is never saved through the setting, the last valid code stays live.
     */
    public function test_setting_keeps_last_valid_code(): void {
        $this->resetAfterTest();
        $setting = new \theme_ltq\admin\setting_customscss('theme_ltq/customscss', 'x', 'x', '', PARAM_RAW);
        $this->assertSame('', $setting->write_setting('.ltq-ok { color: var(--ltq-color-text-default); }'));
        $this->assertNotSame('', $setting->write_setting('.ltq-broken { color: red;'));
        $this->assertSame('.ltq-ok { color: var(--ltq-color-text-default); }', get_config('theme_ltq', 'customscss'));
        $theme = \theme_config::load('ltq');
        $this->assertStringContainsString('.ltq-ok', scss::extra($theme));
        $this->assertStringNotContainsString('ltq-broken', scss::extra($theme));
    }

    /**
     * The precompiled fallback contains the tokens and the theme components as plain CSS, without SCSS comments
     * and without the additional SCSS (US-E12-015 AK4).
     */
    public function test_precompiled_fallback(): void {
        $this->resetAfterTest();
        set_config('customscss', '.ltq-custom { color: red; }', 'theme_ltq');
        set_config('brandcolour', '#f06418', 'theme_ltq');
        $theme = \theme_config::load('ltq');
        $css = scss::precompiled($theme);
        $this->assertStringContainsString('--ltq-color-surface-page:', $css);
        $this->assertStringContainsString('.ltq-theme-toggle', $css);
        $this->assertStringContainsString('--ltq-g-color-primary-500: #f06418;', $css);
        $this->assertStringNotContainsString('ltq-custom', $css);
        $this->assertDoesNotMatchRegularExpression('#^\s*//#m', $css);
        $this->assertStringContainsString('--ltq-color-surface-page:', theme_ltq_get_precompiled_css($theme));
    }

    /**
     * Additional SCSS must not set colour tokens or colour bridges, also not through interpolation
     * (QA-T0.1.0-001). Using tokens and setting properties without colour stays allowed.
     */
    public function test_token_overrides_rejected(): void {
        $this->resetAfterTest();
        $validator = new scss_validator();
        $error = $validator->validate(':root { --ltq-color-text-default: #fff; --ltq-color-surface-page: #fff; }');
        $this->assertNotNull($error);
        $this->assertStringContainsString('--ltq-color-surface-page, --ltq-color-text-default', $error);
        $this->assertStringContainsString(
            get_string('customscsstokens', 'theme_ltq', '--ltq-color-surface-page, --ltq-color-text-default'),
            $error
        );
        $this->assertNotNull($validator->validate('.x { #{"--ltq-" + "color-text-default"}: #fff; }'));
        $this->assertNotNull($validator->validate('body { --bs-body-color: #fff; }'));
        $this->assertNotNull($validator->validate('[data-bs-theme=dark] { --mds-text-default: #000; }'));
        $this->assertNotNull($validator->validate('.btn { --bs-btn-bg: #ff0; }'));
        $this->assertNotNull($validator->validate('@mixin m { --ltq-button-primary-bg: #ff0; } .y { @include m; }'));
        $this->assertNull($validator->validate('.x { color: var(--ltq-color-text-default); --bs-border-radius: 0; }'));
        $this->assertNull($validator->validate('.x { --my-own-colour: red; }'));
    }

    /**
     * The list of protected properties covers colour tokens and the colour bridges, not radius or font.
     */
    public function test_protected_properties(): void {
        $protected = scss_validator::protected_properties();
        foreach (['--ltq-color-text-default', '--ltq-g-color-primary-500', '--bs-primary-rgb', '--bs-body-bg'] as $name) {
            $this->assertArrayHasKey($name, $protected);
        }
        foreach (['--bs-border-radius', '--bs-body-font-family', '--ltq-space-4'] as $name) {
            $this->assertArrayNotHasKey($name, $protected);
        }
        $css = '/* --bs-x: 1 */ a { --bs-navbar-color: red; }';
        $this->assertSame(['--bs-navbar-color'], scss_validator::protected_overrides($css));
    }

    /**
     * Stored additional SCSS that does not compile is left out at run time: theme, tokens and brand layer still
     * compile, and the error is reported through the status check (QA-T0.1.0-002).
     */
    public function test_invalid_stored_scss_left_out_at_runtime(): void {
        $this->resetAfterTest();
        set_config('brandcolour', '#f06418', 'theme_ltq');
        set_config('customscss', ".ltq-ok-first { color: red; }\n.ltq-broken { color: \$doesnotexist; }", 'theme_ltq');
        $theme = \theme_config::load('ltq');
        $extra = scss::extra($theme);
        $this->assertStringContainsString('--ltq-g-color-primary-500: #f06418;', $extra);
        $this->assertStringNotContainsString('ltq-broken', $extra);
        $failure = scss::custom_scss_failure();
        $this->assertNotNull($failure);
        $this->assertStringContainsString('doesnotexist', $failure['error']);

        $result = (new \theme_ltq\check\customscss())->get_result();
        $this->assertSame(\core\check\result::ERROR, $result->get_status());
        $this->assertStringContainsString('doesnotexist', $result->get_details());

        // The whole compilation succeeds and contains tokens, theme and brand layer.
        $method = new \ReflectionMethod($theme, 'get_css_content_from_scss');
        $css = $method->invoke($theme, false);
        $this->assertIsString($css);
        $this->assertStringContainsString('--ltq-color-surface-page', $css);
        $this->assertStringContainsString('.ltq-theme-toggle', $css);
        $this->assertStringContainsString('#f06418', $css);
        $this->assertStringNotContainsString('ltq-ok-first', $css);
    }

    /**
     * The check result is kept per code, so the staging run does not repeat on every compilation; valid code
     * is applied and reported as such. Token overrides set without the form are left out as well.
     */
    public function test_runtime_check_is_cached_and_covers_tokens(): void {
        $this->resetAfterTest();
        set_config('customscss', '.ltq-valid { color: var(--ltq-color-text-default); }', 'theme_ltq');
        $theme = \theme_config::load('ltq');
        $this->assertStringContainsString('.ltq-valid', scss::extra($theme));
        $state = scss::custom_scss_state();
        $this->assertNull($state['error']);
        $this->assertNull(scss::custom_scss_failure());
        $this->assertSame(\core\check\result::OK, (new \theme_ltq\check\customscss())->get_result()->get_status());
        scss::extra($theme);
        $this->assertSame($state, scss::custom_scss_state());

        set_config('customscss', ':root { --ltq-color-text-default: #fff; }', 'theme_ltq');
        $theme = \theme_config::load('ltq');
        $this->assertStringNotContainsString('#fff', scss::extra($theme));
        $this->assertStringContainsString('--ltq-color-text-default', scss::custom_scss_failure()['error']);

        // Saving valid code through the setting forgets the old result.
        $setting = new \theme_ltq\admin\setting_customscss('theme_ltq/customscss', 'x', 'x', '', PARAM_RAW);
        $this->assertSame('', $setting->write_setting('.ltq-again { color: red; }'));
        $this->assertNull(scss::custom_scss_state());
    }

    /**
     * Compiler messages are plain text; the admin template escapes them once (QA-T0.1.0-012).
     */
    public function test_error_message_not_escaped_twice(): void {
        $error = (new scss_validator())->validate(".a { content: \"<b>\"; color: red;\n", false);
        $this->assertNotNull($error);
        $this->assertStringNotContainsString('&quot;', $error);
        $this->assertStringNotContainsString('&lt;', $error);
    }

    /**
     * The precompiled fallback is valid CSS: no SCSS line comments anywhere, also not at the end of a line, so no
     * declaration is lost (QA-T0.1.0-003).
     */
    public function test_precompiled_fallback_without_line_comments(): void {
        $this->resetAfterTest();
        $css = scss::precompiled(\theme_config::load('ltq'));
        $plain = preg_replace(['#/\*.*?\*/#s', '#url\([^)]*\)#', '#"[^"\n]*"#', "#'[^'\n]*'#"], '', $css);
        $this->assertStringNotContainsString('//', $plain);
        $this->assertStringContainsString('animation-iteration-count: 1 !important;', $css);
        $this->assertStringContainsString('scroll-behavior: auto !important;', $css);
        foreach (glob(\core_component::get_component_directory('theme_ltq') . '/scss/ltq/_*.scss') as $file) {
            $this->assertDoesNotMatchRegularExpression('#;\s*//#', file_get_contents($file), basename($file));
        }
    }
}
