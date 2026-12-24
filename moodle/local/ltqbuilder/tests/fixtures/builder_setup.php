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

namespace local_ltqbuilder;

use local_ltqbuilder\local\compat;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\feature;
use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\registry;
use local_ltqbuilder\persistent\page;

/**
 * Common set up of the builder tests: hooks of the builder and of the test plugin, feature flag, documents.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait builder_setup {
    /**
     * Use the hook callbacks of the builder and, optionally, of the test plugin only.
     *
     * @param string|null $fixture Fixture hook file in tests/fixtures, null for the builder alone.
     * @return void
     */
    protected function use_hooks(?string $fixture = 'hooks.php'): void {
        global $CFG;
        require_once(__DIR__ . '/block_fixture.php');
        require_once(__DIR__ . '/media_fixture.php');
        require_once(__DIR__ . '/loginform_fixture.php');
        require_once(__DIR__ . '/invalid_prefix_fixture.php');
        require_once(__DIR__ . '/registration_fixture.php');
        require_once(__DIR__ . '/late_fixture.php');
        $files = ['local_ltqbuilder' => $CFG->dirroot . '/local/ltqbuilder/db/hooks.php'];
        if ($fixture !== null) {
            $files['local_ltqfixture'] = __DIR__ . '/' . $fixture;
        }
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance($files));
        $this->reset_registers();
    }

    /**
     * Forget the collected block types and feature declarations.
     *
     * @return void
     */
    protected function reset_registers(): void {
        registry::reset();
        if (compat::has_console()) {
            \local_ltqconsole\api\features::reset_caches();
        }
        \cache::make('local_ltqbuilder', 'rendered')->purge();
    }

    /**
     * Switch the builder on.
     *
     * @return void
     */
    protected function enable_builder(): void {
        $this->reset_registers();
        feature::set_enabled(true);
        $this->reset_registers();
    }

    /**
     * A block.
     *
     * @param string $type Type name.
     * @param array $props Properties.
     * @param int $version Version.
     * @return \stdClass
     */
    protected static function block(string $type, array $props, int $version = 1): \stdClass {
        return document::decode(json_encode([
            'id' => document::uuid(),
            'type' => $type,
            'version' => $version,
            'props' => (object) $props,
        ]));
    }

    /**
     * A document with one section holding the given blocks.
     *
     * @param \stdClass[] $blocks Blocks.
     * @param array $section Attributes of the section.
     * @param int $headingstart Level of the first heading.
     * @return \stdClass
     */
    protected static function doc(array $blocks, array $section = [], int $headingstart = 2): \stdClass {
        return document::decode(json_encode([
            'schemaVersion' => document::SCHEMA_VERSION,
            'meta' => ['title' => 'Test page', 'lang' => 'en', 'headingStart' => $headingstart],
            'sections' => [array_merge([
                'id' => document::uuid(),
                'label' => 'Welcome',
                'landmark' => true,
                'layout' => 'contained',
                'background' => 'surface',
                'spacing' => 'm',
                'columns' => [['span' => 12, 'blocks' => $blocks]],
            ], $section)],
        ]));
    }

    /**
     * A valid front page document.
     *
     * @return \stdClass
     */
    protected static function valid_doc(): \stdClass {
        return self::doc([
            self::block('hero', ['heading' => 'Learn with us', 'text' => 'Courses for everybody.', 'tone' => 'brand-subtle']),
            self::block('text', ['html' => '<p>Welcome to our <a href="/course/">course catalogue</a>.</p>']),
            self::block('button', ['label' => 'Browse all courses', 'url' => '/course/', 'variant' => 'primary'], 2),
        ]);
    }

    /**
     * Create the front page in the system context.
     *
     * @param \stdClass|null $doc Document, the valid document if null.
     * @return page
     */
    protected function create_frontpage(?\stdClass $doc = null): page {
        global $USER;
        return page_manager::create_page(\context_system::instance(), 'frontpage', '', $doc ?? self::valid_doc(), (int) $USER->id);
    }

    /**
     * Assert that other of every captured event of a class has only keys of its JSON schema and all required ones.
     *
     * @param \core\event\base[] $events Captured events.
     * @param string $class Event class.
     * @return void
     */
    protected function assert_other_matches_schema(array $events, string $class): void {
        $events = array_filter($events, fn($event) => $event instanceof $class);
        $this->assertNotEmpty($events, $class);
        $schema = $class::get_other_schema();
        foreach ($events as $event) {
            $keys = array_keys($event->other ?? []);
            $this->assertSame([], array_values(array_diff($keys, array_keys($schema['properties']))), "Undeclared in {$class}");
            $this->assertSame([], array_values(array_diff($schema['required'], $keys)), "Missing in {$class}");
        }
    }
}
