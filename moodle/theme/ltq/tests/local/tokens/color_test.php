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

namespace theme_ltq\local\tokens;

/**
 * Tests of the colour functions.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(color::class)]
final class color_test extends \basic_testcase {
    /**
     * Contrast after WCAG 2 for known pairs.
     */
    public function test_contrast(): void {
        $this->assertEqualsWithDelta(21.0, color::contrast('#000000', '#ffffff'), 0.001);
        $this->assertEqualsWithDelta(1.0, color::contrast('#777', '#777777'), 0.001);
        // Primary 600 of the design system with white text: 4.92:1 (design system, section 4.3).
        $this->assertEqualsWithDelta(4.92, color::contrast('#ffffff', '#4164ed'), 0.01);
    }

    /**
     * Valid and invalid hex values.
     */
    public function test_is_valid_hex(): void {
        $this->assertTrue(color::is_valid_hex('#0b5cad'));
        $this->assertTrue(color::is_valid_hex('#FFF'));
        $this->assertFalse(color::is_valid_hex('#12345G'));
        $this->assertFalse(color::is_valid_hex('0b5cad'));
        $this->assertFalse(color::is_valid_hex('red'));
        $this->assertFalse(color::is_valid_hex('#0b5cad80'));
    }

    /**
     * A translucent colour is composited over its background.
     */
    public function test_composite(): void {
        $c = color::composite('#00000080', '#ffffff');
        $this->assertSame('#7f7f7f', color::to_hex($c));
    }

    /**
     * The scale of a brand colour equals the result of the token build of the design system (brand Corvana).
     */
    public function test_scale_matches_design_build(): void {
        $scale = color::scale('#f06418');
        $this->assertSame('500', $scale['anchorstep']);
        $this->assertSame([
            '50' => '#fff4f0', '100' => '#ffe8df', '200' => '#ffd3c1', '300' => '#ffb293', '400' => '#fd814a',
            '500' => '#f06418', '600' => '#bf4a00', '700' => '#a03c00', '800' => '#812f00', '900' => '#682500',
            '950' => '#491700',
        ], $scale['steps']);
    }

    /**
     * Invalid input to parse_hex throws.
     */
    public function test_parse_hex_invalid(): void {
        $this->expectException(\InvalidArgumentException::class);
        color::parse_hex('#12345G');
    }

    /**
     * Channel triplets for Bootstrap.
     */
    public function test_rgb_triplet(): void {
        $this->assertSame('65, 100, 237', color::rgb_triplet('#4164ed'));
    }
}
