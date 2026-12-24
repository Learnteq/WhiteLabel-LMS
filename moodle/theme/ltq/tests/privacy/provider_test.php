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
use theme_ltq\local\appearance;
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
     * The colour mode and the appearance preferences are described.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('theme_ltq'));
        $items = $collection->get_collection();
        $this->assertCount(5, $items);
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertSame(
            [compat::OWN_COLOUR_PREFERENCE, appearance::PREF_FONTSCALE, appearance::PREF_READABLEFONT, appearance::PREF_MOTION,
                \theme_ltq\local\announcement::PREFERENCE_PREFIX],
            $names
        );
        $this->assertSame('privacy:metadata:preference:colourmode', $items[0]->get_summary());
    }

    /**
     * The appearance preferences are exported with readable values (US-E01-008 AK3).
     */
    public function test_export_appearance(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        appearance::set(appearance::PREF_FONTSCALE, '125', (int) $user->id);
        appearance::set(appearance::PREF_READABLEFONT, '1', (int) $user->id);
        appearance::set(appearance::PREF_MOTION, 'reduce', (int) $user->id);

        provider::export_user_preferences((int) $user->id);
        $prefs = writer::with_context(\context_system::instance())->get_user_preferences('theme_ltq');
        $this->assertSame('125', $prefs->{appearance::PREF_FONTSCALE}->value);
        $this->assertSame(
            get_string('privacy:preference:fontscale', 'theme_ltq', '125'),
            $prefs->{appearance::PREF_FONTSCALE}->description
        );
        $this->assertSame('1', $prefs->{appearance::PREF_READABLEFONT}->value);
        $this->assertSame('reduce', $prefs->{appearance::PREF_MOTION}->value);
        $this->assertSame(
            get_string('privacy:preference:motion', 'theme_ltq', get_string('appearance:motion:reduce', 'theme_ltq')),
            $prefs->{appearance::PREF_MOTION}->description
        );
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
