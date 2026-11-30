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
 * Tests of the token model and the generation of the token stylesheets.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(generator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(model::class)]
final class generator_test extends \basic_testcase {
    /**
     * The shipped tokens follow the layer rules and pass every contrast pair in light and dark mode.
     */
    public function test_model_valid_and_contrast_ok(): void {
        $model = model::load();
        $this->assertSame([], $model->validate());
        $results = $model->check_contrast($model->get_tokens());
        $this->assertNotEmpty($results);
        $this->assertSame([], array_values(array_filter($results, fn($r) => !$r['ok'])));
    }

    /**
     * Generation is deterministic and the checked in files are up to date.
     */
    public function test_generation_deterministic_and_up_to_date(): void {
        $first = (new generator(model::load()))->files();
        $second = (new generator(new model(model::load()->get_source())))->files();
        $this->assertSame($first, $second);
        $dir = dirname(__DIR__, 3);
        foreach ($first as $relative => $content) {
            $this->assertFileExists($dir . '/' . $relative);
            $this->assertSame(
                $content,
                file_get_contents($dir . '/' . $relative),
                "{$relative} is outdated, run cli/build_tokens.php"
            );
        }
    }

    /**
     * Every token appears in the light block; every semantic token with a dark value appears in the dark block.
     */
    public function test_generation_complete(): void {
        $model = model::load();
        $scss = (new generator($model))->tokens_scss();
        [$root, $dark] = explode(generator::DARK_SELECTOR . ' {', $scss, 2);
        $count = 0;
        foreach ($model->get_tokens() as $path => $token) {
            $this->assertStringContainsString("    " . model::css_name($path) . ': ', $root, $path);
            if (isset($token['modes']['dark'])) {
                $this->assertStringContainsString("    " . model::css_name($path) . ': ', $dark, $path . ' (dark)');
            }
            $count++;
        }
        $this->assertSame(count($model->get_tokens()), $count);
        $this->assertSame($count, preg_match_all('/^    --ltq-/m', $root));
        // Bridge to Bootstrap in both modes.
        foreach (array_keys(generator::BRIDGE_BOOTSTRAP) as $bs) {
            $this->assertStringContainsString("    {$bs}: var(--ltq-", $root);
            $this->assertStringContainsString("    {$bs}: var(--ltq-", $dark);
        }
        $this->assertStringContainsString('--bs-primary-rgb: 65, 100, 237;', $root);
    }

    /**
     * Every bridged property refers to an existing token.
     */
    public function test_bridges_refer_to_existing_tokens(): void {
        $names = array_map([model::class, 'css_name'], array_keys(model::load()->get_tokens()));
        $targets = array_merge(
            array_map(fn($s) => '--ltq-color-' . $s, generator::BRIDGE_BOOTSTRAP),
            array_values(generator::BRIDGE_BOOTSTRAP_STATIC),
            array_values(generator::BRIDGE_GRAYS['light']),
            array_values(generator::BRIDGE_GRAYS['dark']),
            array_map(fn($s) => '--ltq-color-' . $s, generator::BRIDGE_MDS)
        );
        foreach (array_unique($targets) as $target) {
            $this->assertContains($target, $names);
        }
    }

    /**
     * The MDS bridge covers only tokens the core knows, where the core token list is readable (5.3).
     */
    public function test_mds_bridge_matches_core_tokens(): void {
        global $CFG;
        $file = ($CFG->root ?? dirname($CFG->dirroot)) . '/lib/bundles/design-system/scss/tokens/_index_css_vars.scss';
        if (!is_readable($file)) {
            $this->markTestSkipped('No Moodle Design System token list in this version.');
        }
        preg_match_all('/^\s*(--mds-[a-z0-9-]+):/m', file_get_contents($file), $m);
        foreach (array_keys(generator::BRIDGE_MDS) as $mds) {
            $this->assertContains($mds, $m[1]);
        }
    }

    /**
     * Rule violations are reported.
     */
    public function test_validate_reports_errors(): void {
        $model = new model([
            'global' => ['color' => ['a' => ['$type' => 'color', '$value' => '#ffffff']]],
            'semantic' => [
                'color' => [
                    'x' => ['$type' => 'color', '$value' => '{semantic.color.y}'],
                    'y' => ['$type' => 'color', '$value' => '{semantic.color.x}'],
                    'z' => ['$type' => 'color', '$value' => '{global.color.missing}'],
                ],
            ],
            'component' => ['card' => ['bg' => ['$type' => 'color', '$value' => '#000000']]],
        ]);
        $errors = implode("\n", $model->validate());
        $this->assertStringContainsString('Unknown reference: semantic.color.z -> global.color.missing', $errors);
        $this->assertStringContainsString('Layer rule violated: semantic.color.x -> semantic.color.y', $errors);
        $this->assertStringContainsString('Circular reference', $errors);
        $this->assertStringContainsString('Literal in component token: component.card.bg', $errors);
    }

    /**
     * Number formatting follows the design build.
     */
    public function test_number_format(): void {
        $this->assertSame('0.75', model::number(0.75));
        $this->assertSame('400', model::number(400));
        $this->assertSame('0.125', model::number(2 / 16, 4));
        $this->assertSame('-0.025', model::number(-0.025));
        $this->assertSame('#fff', model::short_hex('#ffffff'));
        $this->assertSame('#4164ed', model::short_hex('#4164ed'));
    }
}
