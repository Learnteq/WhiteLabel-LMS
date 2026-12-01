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

namespace local_ltqbuilder\local;

use local_ltqbuilder\builder_setup;
use local_ltqbuilder\hook\block_registration;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/builder_setup.php');

/**
 * Tests of the block register and its hook, with the test plugin local_ltqfixture (US-E28-008, US-E28-009).
 *
 * The test plugin has no relation to the AI package; it proves that the neutral hook is the way in for every
 * plugin (ADR-0004, ADR-0015 decision 4).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(registry::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(block_registration::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqbuilder\block\base::class)]
final class registry_test extends \advanced_testcase {
    use builder_setup;

    #[\Override]
    protected function tearDown(): void {
        registry::reset();
        parent::tearDown();
    }

    public function test_builder_types_without_other_plugins(): void {
        $this->use_hooks(null);
        $names = array_keys(registry::get_types());
        $this->assertEqualsCanonicalizing([
            'hero', 'heading', 'text', 'image', 'button', 'cardgrid', 'courselist',
            'imagetext', 'categorytiles', 'faq', 'testimonial', 'stats', 'video', 'events', 'logos', 'contact', 'loginform',
        ], $names, 'The 16 block types of the MVP plus the heading block (Phase 5 section 6).');
        $this->assertSame('hero', $names[0], 'Types are sorted by category, head first.');
        foreach (registry::get_types() as $type) {
            $this->assertSame('local_ltqbuilder', $type->get_component());
            $this->assertNotSame($type->get_name(), $type->get_title(), 'Every type has a localised title.');
            $this->assertNotSame('', $type->get_description());
            $this->assertSame('local_ltqbuilder/block/' . $type->get_name(), $type->get_template());
        }
        $this->assertNull(registry::get('local_ltqfixture_quote'));
    }

    public function test_test_plugin_registers_a_block_type(): void {
        $this->use_hooks('hooks.php');
        $quote = registry::get('local_ltqfixture_quote');
        $this->assertNotNull($quote);
        $this->assertSame('local_ltqfixture', $quote->get_component());
        $this->assertSame(2, $quote->get_version());
        $this->assertNotSame(registry::signature(), (function () {
            $this->use_hooks(null);
            return registry::signature();
        })->call($this), 'The signature changes with the registered types.');
    }

    public function test_invalid_registrations_are_rejected(): void {
        $this->use_hooks('hooks_invalid.php');
        registry::get_types();
        $this->assertDebuggingCalledCount(2);
        $hero = registry::get('hero');
        $this->assertSame('local_ltqbuilder', $hero->get_component(), 'A foreign hero does not replace the builder type.');
        $this->assertNotNull(registry::get('local_ltqfixture_quote'));
    }

    public function test_failing_callback_keeps_other_types(): void {
        $this->use_hooks('hooks_broken.php');
        $this->assertCount(18, registry::get_types());
        $this->assertDebuggingCalled();
        $this->assertNotNull(registry::get('hero'));
    }

    public function test_registration_rules(): void {
        $this->use_hooks(null);
        $hook = new block_registration();
        $hook->set_component('local_other');
        $this->assertFalse($hook->add_block_type(new \local_ltqfixture\builder\quote()));
        $this->assertDebuggingCalled();
        $hook->set_component('local_ltqfixture');
        $this->assertTrue($hook->add_block_type(new \local_ltqfixture\builder\quote()));
        $this->assertSame(['local_ltqfixture_quote'], array_keys($hook->get_block_types()));
    }

    public function test_migrate_props(): void {
        $this->use_hooks(null);
        $button = registry::get('button');
        $props = registry::migrate_props($button, 1, (object) ['text' => 'Go to the catalogue', 'href' => '/course/']);
        $this->assertSame('Go to the catalogue', $props->label);
        $this->assertFalse($props->newwindow);
        $this->assertSame($props, registry::migrate_props($button, 2, $props));
        $this->expectException(\moodle_exception::class);
        registry::migrate_props($button, 3, $props);
    }
}
