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

namespace theme_ltq\api;

use theme_ltq\local\tokens\color;

/**
 * Tests of the public palette.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(palette::class)]
final class palette_test extends \advanced_testcase {
    #[\Override]
    protected function tearDown(): void {
        palette::reset();
        parent::tearDown();
    }

    public function test_colours_in_both_modes(): void {
        $this->resetAfterTest();
        palette::reset();
        $text = palette::colour('ltq-color-text-default', 'light');
        $surface = palette::colour('ltq-color-surface-default', 'light');
        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $text);
        $this->assertGreaterThanOrEqual(4.5, color::contrast($text, $surface));
        $darktext = palette::colour('ltq-color-text-default', 'dark');
        $darksurface = palette::colour('ltq-color-surface-default', 'dark');
        $this->assertNotSame($text, $darktext);
        $this->assertGreaterThanOrEqual(4.5, color::contrast($darktext, $darksurface));
    }

    public function test_unknown_tokens_and_modes(): void {
        $this->assertNull(palette::colour('ltq-color-does-not-exist', 'light'));
        $this->assertNull(palette::colour('ltq-color-text-default', 'sepia'));
    }

    public function test_brand_colour_changes_action_tokens(): void {
        $this->resetAfterTest();
        palette::reset();
        $default = palette::colour('ltq-color-action-primary-bg', 'light');
        set_config('brandcolour', '#b00020', 'theme_ltq');
        palette::reset();
        $brand = palette::colour('ltq-color-action-primary-bg', 'light');
        $this->assertNotSame($default, $brand);
        $fg = palette::colour('ltq-color-action-primary-fg', 'light');
        $this->assertGreaterThanOrEqual(4.5, color::contrast($fg, $brand));
    }
}
