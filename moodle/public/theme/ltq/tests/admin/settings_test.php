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

namespace theme_ltq\admin;

/**
 * Tests of the settings of theme_ltq and their callbacks.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(setting_brandcolour::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(setting_logoalt::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(setting_customscss::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(settingspage_tabs::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\theme_ltq\local\scss::class)]
final class settings_test extends \advanced_testcase {
    #[\Override]
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Brand colour setting.
     *
     * @return setting_brandcolour
     */
    private function brandcolour(): setting_brandcolour {
        return new setting_brandcolour('theme_ltq/brandcolour', 'Brand colour', '', '');
    }

    /**
     * A conformant colour is saved as entered (normalised).
     */
    public function test_brandcolour_conformant_saved(): void {
        $this->resetAfterTest();
        $this->assertSame('', $this->brandcolour()->write_setting('#0B5CAD'));
        $this->assertSame('#0b5cad', get_config('theme_ltq', 'brandcolour'));
        $summary = setting_brandcolour::summary('#0b5cad');
        $this->assertStringContainsString('#0b5cad', $summary);
    }

    /**
     * An invalid colour is rejected and the previous colour stays.
     */
    public function test_brandcolour_invalid_rejected(): void {
        $this->resetAfterTest();
        set_config('brandcolour', '#0b5cad', 'theme_ltq');
        $error = $this->brandcolour()->write_setting('#12345G');
        $this->assertSame(get_string('brandcolourinvalid', 'theme_ltq', '#12345G'), $error);
        $this->assertSame('#0b5cad', get_config('theme_ltq', 'brandcolour'));
        $this->assertNotSame('', $this->brandcolour()->write_setting('blue'));
        $this->assertNotSame('', $this->brandcolour()->write_setting('rgb(0, 0, 0)'));
    }

    /**
     * A colour below the contrast requirement is saved and shown with its conformant variant (US-E15-001 AK2).
     */
    public function test_brandcolour_corrected_variant_shown(): void {
        $this->resetAfterTest();
        $this->assertSame('', $this->brandcolour()->write_setting('#f06418'));
        $summary = setting_brandcolour::summary('#f06418');
        $this->assertStringContainsString('#f06418', $summary);
        $this->assertStringContainsString('#bf4a00', $summary);
        $this->assertStringContainsString(explode(':', get_string('brandcolourcorrected', 'theme_ltq', (object) [
            'input' => '', 'light' => '', 'dark' => '', 'lightratio' => '',
        ]))[0], $summary);
        global $PAGE, $OUTPUT, $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $PAGE->set_url('/admin/settings.php');
        $OUTPUT = $PAGE->get_renderer('core');
        $html = $this->brandcolour()->output_html('#f06418');
        $this->assertStringContainsString('ltq-brandcolour-summary', $html);
    }

    /**
     * An empty colour restores the default.
     */
    public function test_brandcolour_empty(): void {
        $this->resetAfterTest();
        $this->assertSame('', $this->brandcolour()->write_setting(''));
        $this->assertSame('', get_config('theme_ltq', 'brandcolour'));
        $this->assertSame('', setting_brandcolour::summary(''));
    }

    /**
     * The alternative text is required as soon as a logo is set (US-E15-001 AK4).
     */
    public function test_logoalt_required_with_logo(): void {
        $this->resetAfterTest();
        $setting = new setting_logoalt('theme_ltq/logoalt', 'Alt', '', '', PARAM_TEXT);
        $this->assertTrue($setting->validate(''));
        set_config('logo', '/logo.svg', 'theme_ltq');
        $this->assertSame(get_string('logoaltrequired', 'theme_ltq'), $setting->validate(' '));
        $this->assertTrue($setting->validate('Example academy'));
    }

    /**
     * The SCSS callbacks follow the settings: brand colour, font and validated SCSS.
     */
    public function test_scss_callbacks(): void {
        $this->resetAfterTest();
        set_config('brandcolour', '#f06418', 'theme_ltq');
        set_config('fontfamily', 'atkinson', 'theme_ltq');
        set_config('customscss', '.ltq-x { color: var(--ltq-color-text-default); }', 'theme_ltq');
        $theme = \theme_config::load('ltq');
        $this->assertSame("\$primary: #bf4a00;\n", theme_ltq_get_pre_scss($theme));
        $extra = theme_ltq_get_extra_scss($theme);
        $this->assertStringContainsString('--ltq-g-color-primary-500: #f06418;', $extra);
        $this->assertStringContainsString('--ltq-font-family-body: var(--ltq-g-font-family-readable);', $extra);
        $this->assertStringContainsString('.ltq-x', $extra);
        $main = theme_ltq_get_main_scss_content($theme);
        $this->assertStringContainsString('@import "ltq/tokens";', $main);
        $this->assertStringContainsString('@import "ltq/components";', $main);
        $this->assertSame(\theme_ltq\local\compat::has_react_design_system(), str_contains($main, '@import "ltq/bridge-mds";'));
        $this->assertSame(!\theme_ltq\local\compat::has_core_colour_mode(), str_contains($main, '@import "ltq/boost-dark";'));
    }

    /**
     * Without settings, the defaults of the design system apply.
     */
    public function test_scss_callbacks_defaults(): void {
        $this->resetAfterTest();
        $theme = \theme_config::load('ltq');
        $this->assertSame("\$primary: #4164ed;\n", theme_ltq_get_pre_scss($theme));
        $this->assertSame('', theme_ltq_get_extra_scss($theme));
    }

    /**
     * All settings are in the admin tree and found by the admin search.
     */
    public function test_settings_searchable(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $root = \admin_get_root(true, true);
        $this->assertNotEmpty($root->locate('themesettingltq'));
        foreach (['brandcolour', 'logo', 'logoalt', 'fontfamily', 'headertoggle', 'customscss'] as $name) {
            $found = $root->search($name);
            $names = [];
            foreach ($found as $result) {
                foreach ($result->settings as $setting) {
                    $names[] = $setting->plugin . '/' . $setting->name;
                }
            }
            $this->assertContains('theme_ltq/' . $name, $names, $name);
        }
    }

    /**
     * The additional SCSS is only offered with the capability.
     */
    public function test_customscss_needs_capability(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $this->assertFalse(has_capability('theme/ltq:editexpertscss', \context_system::instance()));
        $this->setAdminUser();
        $this->assertTrue(has_capability('theme/ltq:editexpertscss', \context_system::instance()));
    }

    /**
     * Errors are plain text, escaped once by the admin template (QA-T0.1.0-012).
     */
    public function test_brandcolour_error_plain_text(): void {
        $this->resetAfterTest();
        $error = $this->brandcolour()->write_setting('<b>');
        $this->assertSame(get_string('brandcolourinvalid', 'theme_ltq', '<b>'), $error);
        $this->assertStringNotContainsString('&lt;', $error);
    }

    /**
     * Setting errors are announced and tied to the field: role="alert", aria-describedby and aria-invalid,
     * escaped exactly once and shown once (QA-T0.1.0-007).
     *
     * @param string $class Setting class.
     * @param string $name Setting name.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('error_settings_provider')]
    public function test_error_accessible(string $class, string $name): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $setting = $class === setting_brandcolour::class
            ? new setting_brandcolour('theme_ltq/' . $name, 'Label', '', '')
            : new $class('theme_ltq/' . $name, 'Label', '', '', PARAM_RAW);
        $root = \admin_get_root();
        $fullname = $setting->get_full_name();
        $root->errors[$fullname] = (object) ['data' => 'x', 'id' => $setting->get_id(), 'error' => 'Wrong "<b>" value'];
        try {
            $html = $setting->output_html('x');
        } finally {
            unset($root->errors[$fullname]);
        }
        $errorid = $setting->get_id() . '_error';
        $this->assertStringContainsString('id="' . $errorid . '"', $html);
        $this->assertStringContainsString('role="alert"', $html);
        $this->assertMatchesRegularExpression(
            '/<(input|textarea) aria-invalid="true" aria-describedby="' . $errorid . '"[^>]*id="' . $setting->get_id() . '"/',
            $html
        );
        $this->assertSame(1, substr_count($html, 'Wrong &quot;&lt;b&gt;&quot; value'));
        $this->assertStringNotContainsString('<span class="error">', $html);
        $this->assertStringNotContainsString('&amp;quot;', $html);

        // Without an error nothing is added.
        $html = $setting->output_html('x');
        $this->assertStringNotContainsString('aria-invalid', $html);
        $this->assertStringNotContainsString('role="alert"', $html);
    }

    /**
     * Settings with accessible errors.
     *
     * @return array
     */
    public static function error_settings_provider(): array {
        return [
            'brand colour' => [setting_brandcolour::class, 'brandcolour'],
            'additional SCSS' => [setting_customscss::class, 'customscss'],
        ];
    }

    /**
     * Where the core colour mode exists but is off, the settings page says so and offers the own default
     * (QA-T0.1.0-004); a stored SCSS error is shown on the advanced page (QA-T0.1.0-002).
     */
    public function test_settings_page_notices(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        if (class_exists('\theme_boost\colour_mode')) {
            set_config('enablecolourmodes', 0, 'theme_boost');
            $root = \admin_get_root(true, true);
            $this->assertNotEmpty($root->search('corecolourmodeoff'));
            $this->assertNotEmpty($root->search('defaultcolourmode'));
            set_config('enablecolourmodes', 1, 'theme_boost');
            $root = \admin_get_root(true, true);
            $names = [];
            foreach ($root->search('colourmode') as $result) {
                foreach ($result->settings as $setting) {
                    $names[] = $setting->plugin . '/' . $setting->name;
                }
            }
            $this->assertContains('theme_ltq/corecolourmode', $names);
            $this->assertNotContains('theme_ltq/defaultcolourmode', $names);
        }
        set_config('customscss', '.x { color: $doesnotexist; }', 'theme_ltq');
        set_config('customscssstate', json_encode(['key' => 'k', 'error' => 'Undefined variable', 'time' => time()]), 'theme_ltq');
        $root = \admin_get_root(true, true);
        $this->assertNotEmpty($root->search('customscssfailure'));
    }

    /**
     * After saving with an error, the tab holding the error opens; otherwise the requested or the first tab.
     */
    public function test_tab_with_error_opens(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $root = \admin_get_root(true, true);
        $page = $root->locate('themesettingltq');
        $this->assertInstanceOf(settingspage_tabs::class, $page);
        $this->assertSame('theme_ltq_basics', $page->active_tab());

        $root->errors['s_theme_ltq_customscss'] = (object) ['data' => '.x {', 'id' => 'id_s_theme_ltq_customscss', 'error' => 'e'];
        $this->assertSame('theme_ltq_advanced', $page->active_tab());
        $html = $page->output_html();
        $this->assertMatchesRegularExpression('~<a href="#theme_ltq_advanced"[^>]*class="nav-link active"~', $html);
        $this->assertMatchesRegularExpression('~class="tab-pane active" id="theme_ltq_advanced"~', $html);

        $_GET['activetab'] = 'theme_ltq_colourmode';
        try {
            $this->assertSame('theme_ltq_colourmode', $page->active_tab());
        } finally {
            unset($_GET['activetab']);
        }
        $root->errors = [];
    }
}
