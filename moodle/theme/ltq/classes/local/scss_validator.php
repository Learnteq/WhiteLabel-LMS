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
 * Validation of the additional SCSS before it goes live (US-E12-015 AK1 to AK3).
 *
 * Step 1 parses the code on its own and reports syntax errors with their line number.
 * Step 2 compiles the whole theme with the code in a staging run, so that unknown variables, mixins or functions
 * are found as well. Errors name the line of the code entered by the admin. Nothing of this reaches the live CSS;
 * only valid code is saved.
 * Step 3 rejects code whose CSS sets colour tokens or the colour bridges of the theme (--ltq-*, --bs-*, --mds-*),
 * because these are covered by the contrast check of the brand colour and must not be bypassed (QA-T0.1.0-001).
 *
 * @package    theme_ltq
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class scss_validator {
    /** @var string Marker that separates the CSS of the code under test from the CSS of the theme. */
    private const MARKER = 'ltq-customscss-start';

    /** @var string[] Parts of names of bridged properties that carry no colour. */
    private const NON_COLOUR_PARTS = ['radius', 'font', 'line-height', 'width', 'weight', 'shadow'];

    /**
     * Validate SCSS.
     *
     * @param string $code SCSS entered by the admin.
     * @param bool $staging Whether to run the staging compilation with the whole theme.
     * @return string|null Error message, or null if the code is valid.
     */
    public function validate(string $code, bool $staging = true): ?string {
        if (trim($code) === '') {
            return null;
        }
        $parser = new \core_scss();
        try {
            $parser->compile($code);
        } catch (\ScssPhp\ScssPhp\Exception\ParserException $e) {
            // Plain text: the admin template escapes the message.
            return get_string('customscssinvalid', 'theme_ltq', $this->clean_message($e->getMessage()));
        } catch (\Exception $e) {
            // Unknown variables and mixins may be defined by the theme; the staging run decides.
            unset($e);
        }
        if (!$staging) {
            return null;
        }
        $css = '';
        $error = $this->compile_staging($code, $css);
        if ($error !== null) {
            return get_string('customscssinvalid', 'theme_ltq', $this->clean_message($error));
        }
        $overrides = self::protected_overrides($css);
        if ($overrides) {
            return get_string('customscsstokens', 'theme_ltq', implode(', ', $overrides));
        }
        return null;
    }

    /**
     * Custom properties in CSS that belong to the colour tokens or the colour bridges of the theme.
     *
     * Protected are the colour tokens of the token model (all layers, --ltq-*) and every --bs-* or --mds-* property
     * that the theme sets itself (bridge, brand layer), apart from properties that carry no colour (radius, font,
     * width, shadow), and generally every --bs-* property ending in -rgb, -color or -bg.
     *
     * @param string $css Compiled CSS of the code under test.
     * @return string[] Names of the protected properties set by the CSS, sorted.
     */
    public static function protected_overrides(string $css): array {
        $css = preg_replace('#/\*.*?\*/#s', '', $css);
        preg_match_all('/(?<![\w-])(--[A-Za-z0-9_-]+)\s*:/', $css, $matches);
        $protected = self::protected_properties();
        $found = [];
        foreach (array_unique($matches[1]) as $name) {
            if (isset($protected[$name]) || preg_match('/^--bs-[a-z0-9-]*-(rgb|color|bg)$/', $name)) {
                $found[] = $name;
            }
        }
        sort($found);
        return $found;
    }

    /**
     * Protected custom properties: colour tokens and the colour bridges set by the theme.
     *
     * @return array<string, true> Property names as keys.
     */
    public static function protected_properties(): array {
        static $protected = null;
        if ($protected !== null) {
            return $protected;
        }
        $protected = [];
        foreach (tokens\model::load()->get_tokens() as $path => $token) {
            if ($token['type'] === 'color') {
                $protected[tokens\model::css_name($path)] = true;
            }
        }
        $sources = [(new tokens\brand())->compute('#4164ed')['css']];
        foreach (glob(dirname(__DIR__, 2) . '/scss/ltq/_*.scss') as $file) {
            $sources[] = file_get_contents($file);
        }
        preg_match_all('/(--(?:bs|mds)-[a-z0-9-]+)\s*:/', implode("\n", $sources), $matches);
        foreach (array_unique($matches[1]) as $name) {
            foreach (self::NON_COLOUR_PARTS as $part) {
                if (str_contains($name, $part)) {
                    continue 2;
                }
            }
            $protected[$name] = true;
        }
        return $protected;
    }

    /**
     * Compile the whole theme with the code under test.
     *
     * The code is appended after Boost, the theme and the brand layer, as in the live compilation. Line numbers in
     * errors are translated to lines of the code under test.
     *
     * @param string $code SCSS.
     * @param string|null $css Receives the CSS compiled from the code under test on success.
     * @return string|null Compiler error, or null on success.
     */
    public function compile_staging(string $code, ?string &$css = null): ?string {
        $theme = \theme_config::load('ltq');
        $settings = $theme->settings;
        $theme->settings = clone ($settings ?? new \stdClass());
        $theme->settings->customscss = '';
        $offset = 0;
        try {
            [$paths, $scss] = $theme->get_scss_property();
            $compiler = new \core_scss();
            if (is_string($scss)) {
                $main = file_get_contents($scss);
                $paths = array_merge((array) $paths, [dirname($scss)]);
            } else {
                $main = $scss($theme);
            }
            $compiler->setImportPaths((array) $paths);
            $before = $theme->get_pre_scss_code() . ";\n" . $main . ";\n" . $theme->get_extra_scss_code() . ";\n"
                . '/*! ' . self::MARKER . " */\n";
            $offset = substr_count($before, "\n");
            \core_php_time_limit::raise(120);
            raise_memory_limit(MEMORY_EXTRA);
            $result = (string) $compiler->compile($before . $code);
            $position = strpos($result, self::MARKER);
            $css = $position === false ? $result : substr($result, $position + strlen(self::MARKER));
            return null;
        } catch (\Exception $e) {
            return preg_replace_callback('/line:? (\d+)/', function (array $m) use ($offset): string {
                $line = (int) $m[1] - $offset;
                return $line > 0 ? 'line: ' . $line : $m[0];
            }, $e->getMessage());
        } finally {
            $theme->settings = $settings;
        }
    }

    /**
     * Shorten a compiler message to what helps the admin: the error and the line in the entered code.
     *
     * @param string $message Compiler message.
     * @return string
     */
    private function clean_message(string $message): string {
        $message = str_replace(["\r", "\n"], ' ', $message);
        return trim(preg_replace('/\s+/', ' ', $message));
    }
}
