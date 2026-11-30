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

namespace theme_ltq\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use theme_ltq\local\compat;

/**
 * Tests of the privacy provider.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /**
     * The colour mode preference is described.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('theme_ltq'));
        $items = $collection->get_collection();
        $this->assertCount(1, $items);
        $this->assertSame(compat::OWN_COLOUR_PREFERENCE, $items[0]->get_name());
        $this->assertSame('privacy:metadata:preference:colourmode', $items[0]->get_summary());
    }

    /**
     * The preference is exported for the user it belongs to.
     */
    public function test_export_user_preferences(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        set_user_preference(compat::OWN_COLOUR_PREFERENCE, 'dark', $user);
        set_user_preference(compat::OWN_COLOUR_PREFERENCE, 'light', $other);

        provider::export_user_preferences((int) $user->id);
        $writer = writer::with_context(\context_system::instance());
        $this->assertTrue($writer->has_any_data());
        $prefs = $writer->get_user_preferences('theme_ltq');
        $this->assertSame('dark', $prefs->{compat::OWN_COLOUR_PREFERENCE}->value);
        $this->assertSame(
            get_string('privacy:preference:colourmode', 'theme_ltq', get_string('colourmode:dark', 'theme_ltq')),
            $prefs->{compat::OWN_COLOUR_PREFERENCE}->description
        );
    }

    /**
     * Nothing is exported without a preference or with an invalid value.
     */
    public function test_export_nothing(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        provider::export_user_preferences((int) $user->id);
        $this->assertFalse(writer::with_context(\context_system::instance())->has_any_data());

        set_user_preference(compat::OWN_COLOUR_PREFERENCE, 'purple', $user);
        provider::export_user_preferences((int) $user->id);
        $this->assertFalse(writer::with_context(\context_system::instance())->has_any_data());
    }
}
