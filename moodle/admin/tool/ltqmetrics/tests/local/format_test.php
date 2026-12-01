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

namespace tool_ltqmetrics\local;

/**
 * Tests of the exposition format: escaping, HELP and TYPE lines, names and the strict checker.
 *
 * @package    tool_ltqmetrics
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\format::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\tool_ltqmetrics\local\family::class)]
final class format_test extends \basic_testcase {
    /**
     * Label values escape backslash, double quote and line feed, nothing else.
     */
    public function test_escape_label_value(): void {
        $this->assertSame('a\\\\b', format::escape_label_value('a\\b'));
        $this->assertSame('say \\"hi\\"', format::escape_label_value('say "hi"'));
        $this->assertSame('one\\ntwo', format::escape_label_value("one\ntwo"));
        $this->assertSame('Grüße {x} = \'y\'', format::escape_label_value('Grüße {x} = \'y\''));
        $this->assertSame('\\\\\\"', format::escape_label_value('\\"'));
    }

    /**
     * Help texts escape backslash and line feed, double quotes stay.
     */
    public function test_escape_help(): void {
        $this->assertSame('path C:\\\\x "q"\\nnext', format::escape_help("path C:\\x \"q\"\nnext"));
    }

    /**
     * Values: integers, floats, special values.
     */
    public function test_format_value(): void {
        $this->assertSame('0', format::format_value(0));
        $this->assertSame('-1', format::format_value(-1));
        $this->assertSame('1796144806', format::format_value(1796144806));
        $this->assertSame('3', format::format_value(3.0));
        $this->assertSame('0.25', format::format_value(0.25));
        $small = format::format_value(0.00001);
        $this->assertEqualsWithDelta(0.00001, (float) $small, 1e-12);
        $this->assertSame([], format::validate("# TYPE a gauge\na {$small}\n"));
        $this->assertSame('NaN', format::format_value(NAN));
        $this->assertSame('+Inf', format::format_value(INF));
        $this->assertSame('-Inf', format::format_value(-INF));
    }

    /**
     * Valid and invalid metric and label names.
     */
    public function test_names(): void {
        foreach (['ltq_up', 'a', '_x', 'job:rate5m', 'ltq_adhoc_queue_length'] as $name) {
            $this->assertTrue(format::is_valid_name($name), $name);
        }
        foreach (['', '1abc', 'ltq-up', 'ltq up', "ltq_up\n", 'ltq.up', 'ltqü'] as $name) {
            $this->assertFalse(format::is_valid_name($name), $name);
        }
        foreach (['state', '_x', 'window2'] as $name) {
            $this->assertTrue(format::is_valid_label_name($name), $name);
        }
        foreach (['', '__name__', '2x', 'a:b', 'a-b', "a\n"] as $name) {
            $this->assertFalse(format::is_valid_label_name($name), $name);
        }
    }

    /**
     * Rendering writes HELP, TYPE and samples in order and escapes label values.
     */
    public function test_render(): void {
        $family = new family('ltq_demo', 'gauge', 'Demo with \\ and "quotes".');
        $family->add(1, ['state' => 'a"b', 'kind' => "x\\y\nz"]);
        $family->add(0.5, ['state' => 'c', 'kind' => 'd']);
        $counter = new family('ltq_demo_total', 'counter', 'Counter.');
        $counter->add(2);
        $text = format::render([$family, $counter]);
        $expected = "# HELP ltq_demo Demo with \\\\ and \"quotes\".\n"
            . "# TYPE ltq_demo gauge\n"
            . "ltq_demo{state=\"a\\\"b\",kind=\"x\\\\y\\nz\"} 1\n"
            . "ltq_demo{state=\"c\",kind=\"d\"} 0.5\n"
            . "# HELP ltq_demo_total Counter.\n"
            . "# TYPE ltq_demo_total counter\n"
            . "ltq_demo_total 2\n";
        $this->assertSame($expected, $text);
        $this->assertSame([], format::validate($text));
        $this->assertSame('', format::render([]));
    }

    /**
     * Families reject invalid names, types, help texts, labels and duplicate series.
     */
    public function test_family_validation(): void {
        $cases = [
            fn() => new family('ltq-bad', 'gauge', 'x'),
            fn() => new family('ltq_bad', 'histogram', 'x'),
            fn() => new family('ltq_bad', 'counter', 'x'),
            fn() => new family('ltq_bad', 'gauge', ''),
            fn() => new family('ltq_bad', 'gauge', "a\nb"),
            fn() => (new family('ltq_bad', 'gauge', 'x'))->add(1, ['__x' => 'a']),
            fn() => (new family('ltq_bad', 'gauge', 'x'))->add(1, ['a' => ['array']]),
            fn() => (new family('ltq_bad', 'gauge', 'x'))->add(1, ['a' => "\xff"]),
        ];
        foreach ($cases as $index => $case) {
            try {
                $case();
                $this->fail("Case {$index} was accepted.");
            } catch (\coding_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $family = new family('ltq_ok', 'gauge', 'x');
        $family->add(1, ['a' => '1']);
        try {
            $family->add(2, ['a' => '1']);
            $this->fail('Duplicate series accepted.');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('Duplicate', $e->getMessage());
        }
        try {
            $family->add(2, ['b' => '1']);
            $this->fail('Different label names accepted.');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('different label names', $e->getMessage());
        }
        $copy = family::from_array($family->to_array());
        $this->assertSame($family->to_array(), $copy->to_array());
    }

    /**
     * The strict checker finds the problems a scraper would reject or misread.
     */
    public function test_validate_rejects_invalid_text(): void {
        $valid = "# HELP a x\n# TYPE a gauge\na{b=\"c\"} 1\n";
        $this->assertSame([], format::validate($valid));
        $this->assertSame([], format::validate(''));
        $invalid = [
            'no final line feed' => "# TYPE a gauge\na 1",
            'empty line' => "# TYPE a gauge\n\na 1\n",
            'sample without type' => "a 1\n",
            'second type' => "# TYPE a gauge\n# TYPE a gauge\na 1\n",
            'type after sample' => "a 1\n# TYPE a gauge\n",
            'unknown type' => "# TYPE a gauges\na 1\n",
            'split family' => "# TYPE a gauge\na 1\n# TYPE b gauge\nb 1\na{x=\"1\"} 2\n",
            'duplicate series' => "# TYPE a gauge\na{x=\"1\",y=\"2\"} 1\na{y=\"2\",x=\"1\"} 2\n",
            'invalid value' => "# TYPE a gauge\na one\n",
            'unterminated value' => "# TYPE a gauge\na{x=\"1} 1\n",
            'bad escape' => "# TYPE a gauge\na{x=\"\\t\"} 1\n",
            'label twice' => "# TYPE a gauge\na{x=\"1\",x=\"2\"} 1\n",
            'reserved label' => "# TYPE a gauge\na{__x=\"1\"} 1\n",
            'missing quote' => "# TYPE a gauge\na{x=1} 1\n",
            'counter suffix' => "# TYPE a counter\na 1\n",
            'comment' => "# TYPE a gauge\n# just a comment\na 1\n",
            'help escape' => "# HELP a bad \\t escape\n# TYPE a gauge\na 1\n",
            'invalid name' => "# TYPE 1a gauge\n",
            'invalid utf8' => "# TYPE a gauge\na{x=\"\xff\"} 1\n",
            'two spaces' => "# TYPE a gauge\na  1\n",
        ];
        foreach ($invalid as $case => $text) {
            $this->assertNotEmpty(format::validate($text), $case);
        }
    }
}
