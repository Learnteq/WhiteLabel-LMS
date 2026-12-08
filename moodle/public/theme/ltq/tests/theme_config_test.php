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

namespace theme_ltq;

/**
 * Tests of the theme configuration (config.php).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class theme_config_test extends \advanced_testcase {
    /**
     * Like Boost, the theme loads no YUI style sheets (QA-T0.1.0-006).
     */
    public function test_no_yui_css_modules(): void {
        $theme = \theme_config::load('ltq');
        $this->assertSame('ltq', $theme->name);
        $this->assertSame([], $theme->yuicssmodules);
        $this->assertSame(\theme_config::load('boost')->yuicssmodules, $theme->yuicssmodules);
    }

    /**
     * The theme registers its status checks.
     */
    public function test_status_checks(): void {
        $ids = array_map(fn(\core\check\check $check): string => $check->get_ref(), \core\check\manager::get_status_checks());
        $this->assertContains('theme_ltq_customscss', $ids);
        $this->assertContains('theme_ltq_colourmode', $ids);
    }
}
