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

namespace local_ltqbuilder\block;

use local_ltqbuilder\local\render\render_context;

/**
 * Block B16 Login form: the place of the login form of the core on the login page (mandatory block, rule R10).
 *
 * The block renders no form of its own. On the login page it marks where theme_ltq puts the output of the core, so
 * the login form, the identity providers and the messages of the core stay unchanged (template T05 is not
 * overridden). The preview shows a stand-in. The block belongs to the login page only and cannot be removed there;
 * rule R10 requires it exactly once on the login page and forbids it elsewhere.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class loginform extends base {
    /** @var string Marker of the place of the core login form in the rendered page. */
    public const MARKER = '<!--ltqbuilder:loginform-->';

    #[\Override]
    public function get_name(): string {
        return 'loginform';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'system';
    }

    #[\Override]
    public function get_icon(): string {
        return 'i/user';
    }

    #[\Override]
    public function provides(): array {
        return [\local_ltqbuilder\local\checks\rules\r10_login_block::PROVIDES];
    }

    #[\Override]
    public function get_rules(): array {
        return ['R10'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        return [
            'preview' => $context->preview || $context->sample !== null,
            'markerhtml' => self::MARKER,
        ];
    }
}
