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

namespace local_ltqcontent;

/**
 * Tests of the service definitions.
 *
 * @package    local_ltqcontent
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class services_test extends \basic_testcase {
    /**
     * Each external function declares the feature key it checks (OP-7.D08).
     */
    public function test_services_declare_feature_keys(): void {
        $functions = [];
        require(__DIR__ . '/../db/services.php');
        $this->assertSame([
            'local_ltqcontent_get_course_structure' => 'local_ltqcontent:contentapi',
            'local_ltqcontent_get_content_text' => 'local_ltqcontent:contentapi',
            'local_ltqcontent_get_metadata' => 'local_ltqcontent:contentapi',
            'local_ltqcontent_set_metadata' => 'local_ltqcontent:metadata',
            'local_ltqcontent_save_fieldprofile' => 'local_ltqcontent:contentapi',
        ], array_map(static fn (array $function): ?string => $function['ltqfeature'] ?? null, $functions));
    }
}
