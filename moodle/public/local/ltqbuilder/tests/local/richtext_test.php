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

/**
 * Tests of the rich text helper.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(richtext::class)]
final class richtext_test extends \advanced_testcase {
    public function test_clean(): void {
        $this->assertSame(
            '<p>Grüße <a href="https://example.org/">aus Köln</a></p>',
            richtext::clean('<p style="font-size:30px">Grüße <a href="https://example.org/" onmouseover="x()">aus Köln</a></p>')
        );
        $this->assertSame('<ul><li>Eins</li></ul>', richtext::clean('<ul><li>Eins</li></ul><video src="v.mp4"></video>'));
        $this->assertSame('', richtext::clean('   '));
    }

    public function test_format_keeps_output_free_of_styles(): void {
        $this->resetAfterTest();
        $html = richtext::format('<p>Text <span style="color:red">red</span></p>', \context_system::instance());
        $this->assertStringNotContainsString('style=', $html);
        $this->assertStringContainsString('red', $html);
    }

    public function test_remove_attributes_keeps_elements(): void {
        $this->assertSame(
            '<p><img src="a.png" alt="A"></p>',
            richtext::remove_attributes('<p style="x"><img src="a.png" alt="A" onerror="x()"></p>')
        );
    }

    public function test_headings_and_links(): void {
        $html = '<h2>Über uns</h2><p><a href="/a">Kurse</a> <a href="/b" target="_blank"> </a></p><h4>Team</h4>'
            . '<p><a href="/c" aria-label="Kontakt"></a></p>';
        $this->assertSame([['level' => 2, 'text' => 'Über uns'], ['level' => 4, 'text' => 'Team']], richtext::headings($html));
        $links = richtext::links($html);
        $this->assertCount(3, $links);
        $this->assertSame(['text' => 'Kurse', 'url' => '/a', 'newwindow' => false], $links[0]);
        $this->assertSame(['text' => '', 'url' => '/b', 'newwindow' => true], $links[1]);
        $this->assertSame('Kontakt', $links[2]['text']);
        $this->assertSame([], richtext::links(''));
    }
}
