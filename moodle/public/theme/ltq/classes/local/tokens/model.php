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
 * Design token model: reads the DTCG file of the design system, checks its rules and resolves references.
 *
 * Three layers (global, semantic, component). Components reference semantic tokens only, semantic tokens
 * reference global tokens only. Colour modes are stored as extension org.learnteq.modes on semantic tokens.
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class model {
    /** @var string[] Colour modes the theme renders. High contrast follows in a later release (US-E12-013). */
    public const MODES = ['light', 'dark'];

    /**
     * @var string[] Colour modes the contrast check covers. Like the token build of the design system, this includes
     * high contrast with its own thresholds, so a brand colour is accepted and corrected the same way there
     * (QA-T0.1.0-015). High contrast is checked, not rendered yet.
     */
    public const CHECK_MODES = ['light', 'dark', 'high-contrast'];

    /** @var array<string, array> Flattened tokens by path, in source order. */
    private array $tokens = [];

    /** @var array The source document. */
    private array $source;

    /**
     * Constructor.
     *
     * @param array $source Decoded token document.
     */
    public function __construct(array $source) {
        $this->source = $source;
        $this->flatten([
            'global' => $source['global'] ?? [],
            'semantic' => $source['semantic'] ?? [],
            'component' => $source['component'] ?? [],
        ], [], null);
    }

    /**
     * Path of the token file shipped with the theme.
     *
     * @return string
     */
    public static function default_file(): string {
        return dirname(__DIR__, 3) . '/tokens/ltq.tokens.json';
    }

    /**
     * Load the token file shipped with the theme or another file.
     *
     * @param string|null $file Path of a DTCG token file.
     * @return self
     * @throws \moodle_exception If the file cannot be read or decoded.
     */
    public static function load(?string $file = null): self {
        static $cache = [];
        $file = $file ?? self::default_file();
        if (!isset($cache[$file])) {
            $json = is_readable($file) ? file_get_contents($file) : false;
            $data = $json === false ? null : json_decode($json, true);
            if (!is_array($data)) {
                throw new \moodle_exception('tokenfileinvalid', 'theme_ltq', '', $file);
            }
            $cache[$file] = new self($data);
        }
        return $cache[$file];
    }

    /**
     * Flatten the token tree.
     *
     * @param array $node Tree node.
     * @param string[] $path Path of the node.
     * @param string|null $type Inherited $type.
     */
    private function flatten(array $node, array $path, ?string $type): void {
        $type = $node['$type'] ?? $type;
        if (array_key_exists('$value', $node)) {
            $key = implode('.', $path);
            $this->tokens[$key] = [
                'path' => $key,
                'type' => $type,
                'value' => $node['$value'],
                'modes' => $node['$extensions']['org.learnteq.modes'] ?? [],
                'ext' => $node['$extensions'] ?? [],
            ];
            return;
        }
        foreach ($node as $k => $v) {
            if (str_starts_with((string) $k, '$') || !is_array($v)) {
                continue;
            }
            $this->flatten($v, array_merge($path, [(string) $k]), $type);
        }
    }

    /**
     * All tokens by path.
     *
     * @return array<string, array>
     */
    public function get_tokens(): array {
        return $this->tokens;
    }

    /**
     * The source document.
     *
     * @return array
     */
    public function get_source(): array {
        return $this->source;
    }

    /**
     * Contrast configuration (thresholds and pairs).
     *
     * @return array
     */
    public function get_contrast_config(): array {
        return $this->source['$extensions']['org.learnteq.contrast'] ?? ['thresholds' => [], 'pairs' => []];
    }

    /**
     * Whether a value is a reference such as {global.color.primary.600}.
     *
     * @param mixed $v Value.
     * @return bool
     */
    public static function is_ref(mixed $v): bool {
        return is_string($v) && preg_match('/^\{[^}]+\}$/', $v) === 1;
    }

    /**
     * Path of a reference.
     *
     * @param string $v Reference.
     * @return string
     */
    public static function ref_path(string $v): string {
        return substr($v, 1, -1);
    }

    /**
     * Layer of a path.
     *
     * @param string $path Token path.
     * @return string global, semantic or component.
     */
    public static function layer(string $path): string {
        return explode('.', $path)[0];
    }

    /**
     * CSS custom property name of a token.
     *
     * @param string $path Token path.
     * @return string
     */
    public static function css_name(string $path): string {
        $parts = explode('.', $path);
        $layer = array_shift($parts);
        $name = strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', implode('-', $parts)));
        return $layer === 'global' ? '--ltq-g-' . $name : '--ltq-' . $name;
    }

    /**
     * Check the layer rules, references, literals in components and name collisions.
     *
     * @return string[] Errors, empty when the model is valid.
     */
    public function validate(): array {
        $errors = [];
        $names = [];
        foreach ($this->tokens as $p => $t) {
            $refs = [];
            foreach (array_merge([$t['value']], array_values($t['modes'])) as $v) {
                if (self::is_ref($v)) {
                    $refs[] = self::ref_path($v);
                }
                if (is_array($v)) {
                    foreach ($v as $layerv) {
                        if (is_array($layerv)) {
                            foreach ($layerv as $inner) {
                                if (self::is_ref($inner)) {
                                    $refs[] = self::ref_path($inner);
                                }
                            }
                        }
                    }
                }
            }
            $from = self::layer($p);
            foreach ($refs as $r) {
                if (!isset($this->tokens[$r])) {
                    $errors[] = "Unknown reference: {$p} -> {$r}";
                    continue;
                }
                $to = self::layer($r);
                if (($from === 'component' && $to !== 'semantic') || ($from !== 'component' && $to !== 'global')) {
                    $errors[] = "Layer rule violated: {$p} -> {$r}";
                }
            }
            if ($from === 'component' && !self::is_ref($t['value'])) {
                $errors[] = "Literal in component token: {$p}";
            }
            $n = self::css_name($p);
            if (isset($names[$n])) {
                $errors[] = "Name collision {$n}: {$names[$n]} and {$p}";
            }
            $names[$n] = $p;
            foreach (self::CHECK_MODES as $mode) {
                try {
                    $this->resolve($this->tokens, $p, $mode);
                } catch (\moodle_exception $e) {
                    $errors[] = $e->debuginfo ?? $e->getMessage();
                }
            }
        }
        return array_values(array_unique($errors));
    }

    /**
     * The alias or value of a token in a mode.
     *
     * @param array $t Token.
     * @param string $mode Mode.
     * @return mixed
     */
    public static function value_for_mode(array $t, string $mode): mixed {
        if ($mode !== 'light' && isset($t['modes'][$mode])) {
            return $t['modes'][$mode];
        }
        return $t['value'];
    }

    /**
     * Resolve a token in a mode to its literal value.
     *
     * @param array $set Token set (the model's tokens or a modified copy).
     * @param string $path Token path.
     * @param string $mode Mode.
     * @param string[] $seen Paths already visited, for the circular reference check.
     * @return array{token: array, value: mixed, path: string}
     * @throws \moodle_exception On unknown tokens and circular references.
     */
    public function resolve(array $set, string $path, string $mode, array $seen = []): array {
        if (in_array($path, $seen, true)) {
            throw new \moodle_exception(
                'tokenerror',
                'theme_ltq',
                '',
                null,
                'Circular reference: ' . implode(' -> ', array_merge($seen, [$path]))
            );
        }
        if (!isset($set[$path])) {
            throw new \moodle_exception('tokenerror', 'theme_ltq', '', null, 'Unknown token: ' . $path);
        }
        $t = $set[$path];
        $v = self::value_for_mode($t, $mode);
        if (self::is_ref($v)) {
            return $this->resolve($set, self::ref_path($v), $mode, array_merge($seen, [$path]));
        }
        return ['token' => $t, 'value' => $v, 'path' => $path];
    }

    /**
     * Hex value of a colour value (string or DTCG colour object).
     *
     * @param mixed $v Value.
     * @return string
     */
    public static function color_hex(mixed $v): string {
        if (is_string($v)) {
            return color::to_hex(color::parse_hex($v));
        }
        if (isset($v['alpha']) && $v['alpha'] < 1) {
            return color::to_hex(array_merge(color::parse_hex($v['hex']), ['a' => (float) $v['alpha']]));
        }
        return $v['hex'];
    }

    /**
     * Resolved hex colour of a token in a mode.
     *
     * @param array $set Token set.
     * @param string $path Token path.
     * @param string $mode Mode.
     * @return string
     */
    public function hex_of(array $set, string $path, string $mode): string {
        $r = $this->resolve($set, $path, $mode);
        if ($r['token']['type'] !== 'color') {
            throw new \moodle_exception('tokenerror', 'theme_ltq', '', null, $path . ' is not a colour');
        }
        return self::color_hex($r['value']);
    }

    /**
     * Check all contrast pairs of the given modes.
     *
     * @param array $set Token set.
     * @param string[] $modes Modes to check.
     * @return array[] One result per pair and mode with keys mode, fg, bg, kind, fghex, bghex, ratio, min, ok.
     */
    public function check_contrast(array $set, array $modes = self::CHECK_MODES): array {
        $cfg = $this->get_contrast_config();
        $results = [];
        foreach ($modes as $mode) {
            $page = $this->hex_of($set, 'semantic.color.surface.page', $mode);
            foreach ($cfg['pairs'] as [$fg, $bg, $kind]) {
                $bghex = $this->hex_of($set, $bg, $mode);
                if (color::parse_hex($bghex)['a'] < 1) {
                    $bghex = color::to_hex(color::composite($bghex, $page));
                }
                $fghex = $this->hex_of($set, $fg, $mode);
                $ratio = color::contrast($fghex, $bghex);
                $thresholds = $mode === 'high-contrast' && isset($cfg['thresholds-high-contrast'])
                    ? $cfg['thresholds-high-contrast'] : $cfg['thresholds'];
                $min = (float) $thresholds[$kind];
                $results[] = [
                    'mode' => $mode, 'fg' => $fg, 'bg' => $bg, 'kind' => $kind, 'fghex' => $fghex, 'bghex' => $bghex,
                    'ratio' => $ratio, 'min' => $min, 'ok' => $ratio + 1e-9 >= $min,
                ];
            }
        }
        return $results;
    }

    /**
     * Format a number the way JavaScript prints it for the values used in tokens.
     *
     * @param float|int $n Number.
     * @param int|null $decimals Round to this many decimals first (like Number.toFixed), or null.
     * @return string
     */
    public static function number(float|int $n, ?int $decimals = null): string {
        if ($decimals !== null) {
            $n = round($n, $decimals);
        }
        if ((float) $n === floor((float) $n) && abs($n) < 1e15) {
            return (string) (int) $n;
        }
        $s = rtrim(rtrim(sprintf('%.10F', $n), '0'), '.');
        return $s === '-0' ? '0' : $s;
    }

    /**
     * Short form of a hex colour where possible (#ffffff becomes #fff), as the style guide asks for.
     *
     * @param string $hex Colour.
     * @return string
     */
    public static function short_hex(string $hex): string {
        if (preg_match('/^#([0-9a-f])\1([0-9a-f])\2([0-9a-f])\3$/i', $hex, $m)) {
            return '#' . $m[1] . $m[2] . $m[3];
        }
        return $hex;
    }

    /**
     * CSS for a dimension value. Spacing in px becomes rem.
     *
     * @param array $v Dimension {value, unit}.
     * @param string $path Token path.
     * @return string
     */
    private static function dimension(array $v, string $path): string {
        if ($v['unit'] === 'px' && str_starts_with($path, 'global.space.') && $v['value'] != 0) {
            return self::number($v['value'] / 16, 4) . 'rem';
        }
        if ($v['value'] == 0) {
            return '0';
        }
        return self::number($v['value']) . $v['unit'];
    }

    /**
     * CSS for a literal value.
     *
     * @param array $t Token (type and extensions).
     * @param string $path Token path.
     * @param mixed $v Value.
     * @return string
     */
    private static function literal(array $t, string $path, mixed $v): string {
        switch ($t['type']) {
            case 'color':
                return self::short_hex(self::color_hex($v));
            case 'dimension':
                $fl = $t['ext']['org.learnteq.fluid'] ?? null;
                if ($fl) {
                    $minr = $v['value'];
                    $maxr = $fl['max']['value'];
                    $vmin = $fl['viewportMin']['value'] / 16;
                    $vmax = $fl['viewportMax']['value'] / 16;
                    $slope = ($maxr - $minr) / ($vmax - $vmin);
                    $base = $minr - $slope * $vmin;
                    return 'clamp(' . self::number($minr) . 'rem, ' . self::number($base, 4) . 'rem + '
                        . self::number($slope * 100, 4) . 'vw, ' . self::number($maxr) . 'rem)';
                }
                return self::dimension($v, $path);
            case 'duration':
                return self::number($v['value']) . $v['unit'];
            case 'cubicBezier':
                return 'cubic-bezier(' . implode(', ', array_map(fn($n) => self::number($n), $v)) . ')';
            case 'fontFamily':
                $list = is_array($v) ? $v : [$v];
                return implode(', ', array_map(function (string $f): string {
                    $generic = preg_match('/^(system-ui|sans-serif|serif|monospace|ui-monospace)$/', $f);
                    return (preg_match('/\s|^\d/', $f) && !$generic) ? '"' . $f . '"' : $f;
                }, $list));
            case 'fontWeight':
            case 'number':
                return is_numeric($v) ? self::number($v) : (string) $v;
            case 'shadow':
                $layers = (is_array($v) && array_is_list($v)) ? $v : [$v];
                if (!$layers) {
                    return 'none';
                }
                return implode(', ', array_map(function (array $l): string {
                    $c = self::is_ref($l['color']) ? 'var(' . self::css_name(self::ref_path($l['color'])) . ')'
                        : self::color_hex($l['color']);
                    return (!empty($l['inset']) ? 'inset ' : '') . self::dimension($l['offsetX'], '') . ' '
                        . self::dimension($l['offsetY'], '') . ' ' . self::dimension($l['blur'], '') . ' '
                        . self::dimension($l['spread'], '') . ' ' . $c;
                }, $layers));
            default:
                throw new \moodle_exception('tokenerror', 'theme_ltq', '', null, "Unknown type {$t['type']} at {$path}");
        }
    }

    /**
     * CSS value of a token value: a var() for references, else the literal.
     *
     * @param array $t Token.
     * @param string $path Token path.
     * @param mixed $v Value or reference.
     * @return string
     */
    public static function css_value(array $t, string $path, mixed $v): string {
        return self::is_ref($v) ? 'var(' . self::css_name(self::ref_path($v)) . ')' : self::literal($t, $path, $v);
    }
}
