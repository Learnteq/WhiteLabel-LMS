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
 * Tests of the SVG sanitiser (US-E15-001 AK3).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(svg_sanitiser::class)]
final class svg_sanitiser_test extends \advanced_testcase {
    /**
     * Scripts, event handlers and external references are removed, the drawing stays.
     */
    public function test_sanitise(): void {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" onload="alert(1)">'
            . '<script>alert(1)</script><rect width="10" height="10" fill="#000" onclick="x()"/>'
            . '<image href="https://example.com/x.png"/><use xlink:href="#a"/>'
            . '<a href="javascript:alert(1)"><text>t</text></a><foreignObject><div>x</div></foreignObject></svg>';
        $clean = svg_sanitiser::sanitise($svg);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onload', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('example.com', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('foreignObject', $clean);
        $this->assertStringContainsString('<rect width="10" height="10" fill="#000"/>', $clean);
        $this->assertStringContainsString('xlink:href="#a"', $clean);
    }

    /**
     * Broken or dangerous documents become an empty SVG.
     */
    public function test_invalid_documents(): void {
        $empty = '<svg xmlns="http://www.w3.org/2000/svg"/>';
        $this->assertSame($empty, svg_sanitiser::sanitise('not xml'));
        $this->assertSame($empty, svg_sanitiser::sanitise('<html><body/></html>'));
        $this->assertSame($empty, svg_sanitiser::sanitise('<!DOCTYPE svg [<!ENTITY x "y">]><svg>&x;</svg>'));
    }

    /**
     * The logo file of the setting is cleaned in place.
     */
    public function test_sanitise_setting_file(): void {
        $this->resetAfterTest();
        $context = \context_system::instance();
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id, 'component' => 'theme_ltq', 'filearea' => 'logo', 'itemid' => 0,
            'filepath' => '/', 'filename' => 'logo.svg',
        ], '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><circle r="4"/></svg>');
        set_config('logo', '/logo.svg', 'theme_ltq');
        $this->assertTrue(svg_sanitiser::sanitise_setting_file('logo'));
        $file = get_file_storage()->get_file($context->id, 'theme_ltq', 'logo', 0, '/', 'logo.svg');
        $this->assertStringNotContainsString('script', $file->get_content());
        $this->assertFalse(svg_sanitiser::sanitise_setting_file('logo'));
    }

    /**
     * Bypasses of the former blocklist are removed: animation elements that rewrite links, tab characters in
     * schemes, style sheets with external resources; links are unwrapped (QA-T0.1.0-008).
     */
    public function test_allowlist_regressions(): void {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg">'
            . '<a id="l"><set attributeName="href" to="java&#9;script:alert(1)"/><text>t</text></a>'
            . '<animate attributeName="href" values="#a;data:text/html,&lt;script&gt;alert(1)&lt;/script&gt;"/>'
            . '<style>@import url(https://evil.example/x.css);</style>'
            . '<style>.c { fill: url(//evil.example/p.svg#a); }</style>'
            . '<style>.ok { fill: #000; }</style>'
            . '<rect width="1" height="1" fill="url(#g)" style="fill: url( https://evil.example/t )"/>'
            . '<image href="java&#10;script:alert(1)"/>'
            . '<x:foo xmlns:x="urn:x"/>'
            . '</svg>';
        $clean = svg_sanitiser::sanitise($svg);
        foreach (['<set', '<animate', '@import', 'evil.example', 'javascript', 'script', '<a', 'x:foo'] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $clean, $needle);
        }
        $this->assertStringContainsString('<text>t</text>', $clean);
        $this->assertStringContainsString('.ok { fill: #000; }', $clean);
        $this->assertStringContainsString('fill="url(#g)"', $clean);
    }
}
