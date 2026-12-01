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
 * Brand layer: tone scale from the brand colour, contrast check and correction to the nearest conformant step.
 *
 * Same algorithm as the token build of the design system (US-E15-001 AK2, design system section 12.2):
 * 1. The brand colour becomes the step of the primary scale with the nearest lightness.
 * 2. In light mode the main action carries exactly the brand colour, hover and active one and two steps darker.
 * 3. Every contrast pair is checked in light, dark and high contrast mode (high contrast is checked, not rendered
 *    yet). A failing pair moves the brand step away from its
 *    counterpart (darker against light surfaces, lighter against dark ones), together with hover and active.
 * 4. If no conformant step exists, the colour is rejected and the last valid CSS stays live (US-E12-015 AK3).
 *
 * The result is plain CSS (custom properties only), so it cannot break the SCSS compilation.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class brand {
    /** @var string[] Steps of a tone scale. */
    public const STEPS = ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'];

    /** @var array<int, string[]> Tokens that move together. */
    private const GROUPS = [
        ['semantic.color.action.primary.bg', 'semantic.color.action.primary.bg-hover', 'semantic.color.action.primary.bg-active'],
        ['semantic.color.text.link', 'semantic.color.text.link-hover'],
    ];

    /** @var model Token model. */
    private model $model;

    /**
     * Constructor.
     *
     * @param model|null $model Token model, the shipped tokens by default.
     */
    public function __construct(?model $model = null) {
        $this->model = $model ?? model::load();
    }

    /**
     * Terminal path of a token in a mode, for example global.color.primary.600.
     *
     * @param array $set Token set.
     * @param string $path Token path.
     * @param string $mode Mode.
     * @return string
     */
    private function terminal(array $set, string $path, string $mode): string {
        return $this->model->resolve($set, $path, $mode)['path'];
    }

    /**
     * Compute the brand layer for a primary colour.
     *
     * @param string $primary Brand colour as #rgb or #rrggbb.
     * @return array Keys: input, anchorstep, steps, adjustments, fails, ok, conformant (hex per mode), css, set (token set
     *     with the brand values).
     * @throws \InvalidArgumentException If the colour is not a valid hex colour.
     */
    public function compute(string $primary): array {
        if (!color::is_valid_hex($primary)) {
            throw new \InvalidArgumentException('Invalid colour: ' . $primary);
        }
        $input = color::to_hex(color::parse_hex($primary));
        $set = $this->model->get_tokens();
        $scale = color::scale($input);
        foreach ($scale['steps'] as $s => $v) {
            $set["global.color.primary.{$s}"]['value'] = $v;
        }
        $overrides = array_fill_keys(model::CHECK_MODES, []);
        $adjustments = [];

        $i = array_search($scale['anchorstep'], self::STEPS, true);
        foreach (self::GROUPS[0] as $n => $p) {
            $next = '{global.color.primary.' . self::STEPS[min(count(self::STEPS) - 1, $i + $n)] . '}';
            $set[$p]['value'] = $next;
            $overrides['light'][$p] = $next;
        }

        foreach (model::CHECK_MODES as $mode) {
            for ($round = 0; $round < 12; $round++) {
                $fails = array_filter($this->model->check_contrast($set, [$mode]), fn($r) => !$r['ok']);
                if (!$fails) {
                    break;
                }
                $changed = false;
                foreach ($fails as $f) {
                    foreach ([$f['bg'], $f['fg']] as $side) {
                        if (
                            !preg_match('/^global\.color\.(\w+)\.(\d+)$/', $this->terminal($set, $side, $mode), $m)
                                || $m[1] !== 'primary'
                        ) {
                            continue;
                        }
                        $other = $side === $f['bg'] ? $f['fghex'] : $f['bghex'];
                        $otherislight = color::contrast('#ffffff', $other) < color::contrast('#000000', $other);
                        $dir = $otherislight ? 1 : -1;
                        $group = [$side];
                        foreach (self::GROUPS as $g) {
                            if (in_array($side, $g, true)) {
                                $group = $g;
                            }
                        }
                        $idx = array_search($m[2], self::STEPS, true) + $dir;
                        if ($idx < 0 || $idx >= count(self::STEPS)) {
                            continue;
                        }
                        foreach ($group as $gp) {
                            if (
                                !preg_match('/^global\.color\.(\w+)\.(\d+)$/', $this->terminal($set, $gp, $mode), $gm)
                                    || $gm[1] !== 'primary'
                            ) {
                                continue;
                            }
                            $gi = min(count(self::STEPS) - 1, max(0, array_search($gm[2], self::STEPS, true) + $dir));
                            $next = '{global.color.primary.' . self::STEPS[$gi] . '}';
                            if ($mode === 'light') {
                                $set[$gp]['value'] = $next;
                            } else {
                                $set[$gp]['modes'][$mode] = $next;
                            }
                            $overrides[$mode][$gp] = $next;
                            $adjustments[] = [
                                'mode' => $mode,
                                'token' => $gp,
                                'from' => $gm[2],
                                'to' => self::STEPS[$gi],
                                'reason' => sprintf('%s / %s %.2f:1 < %.2f:1', $f['fg'], $f['bg'], $f['ratio'], $f['min']),
                            ];
                        }
                        $changed = true;
                        break;
                    }
                }
                if (!$changed) {
                    break;
                }
            }
        }

        $results = $this->model->check_contrast($set);
        $fails = array_values(array_filter($results, fn($r) => !$r['ok']));
        $conformant = [];
        foreach (model::MODES as $mode) {
            $conformant[$mode] = $this->model->hex_of($set, 'semantic.color.action.primary.bg', $mode);
        }
        return [
            'input' => $input,
            'anchorstep' => $scale['anchorstep'],
            'steps' => $scale['steps'],
            'adjustments' => $adjustments,
            'results' => $results,
            'fails' => $fails,
            'ok' => !$fails,
            'conformant' => $conformant,
            'css' => $fails ? '' : $this->css($set, $scale['steps'], $overrides),
            'set' => $set,
        ];
    }

    /**
     * Write the brand layer.
     *
     * @param array $set Token set with brand values.
     * @param array $steps Primary scale.
     * @param array $overrides Overridden semantic tokens per mode.
     * @return string
     */
    private function css(array $set, array $steps, array $overrides): string {
        $ov = function (string $mode) use ($overrides): array {
            $lines = [];
            foreach ($overrides[$mode] as $p => $v) {
                $lines[] = model::css_name($p) . ': var(' . model::css_name(model::ref_path($v)) . ');';
            }
            return $lines;
        };
        $light = [];
        foreach ($steps as $s => $v) {
            $light[] = "--ltq-g-color-primary-{$s}: {$v};";
        }
        $light = array_merge($light, $ov('light'), generator::bridge_rgb($this->model, $set, 'light'));
        // Light overrides stand on :root without a mode selector and would win in dark mode as well.
        // So the dark block repeats these tokens with their own dark value.
        $keep = [];
        foreach (array_keys($overrides['light']) as $p) {
            if (!isset($overrides['dark'][$p]) && isset($set[$p]['modes']['dark'])) {
                $keep[] = model::css_name($p) . ': ' . model::css_value($set[$p], $p, $set[$p]['modes']['dark']) . ';';
            }
        }
        $dark = array_merge($keep, $ov('dark'), generator::bridge_rgb($this->model, $set, 'dark'));
        return generator::block(':root', $light) . generator::block(generator::DARK_SELECTOR, $dark);
    }
}
