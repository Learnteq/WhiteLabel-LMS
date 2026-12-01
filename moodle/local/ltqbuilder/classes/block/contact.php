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
 * Block B15 Contact: contact details of a service point.
 *
 * Name and address are in an address element, telephone and e-mail are links with visible labels. The block has no
 * contact form and loads nothing from other services. At least one way of contact is required.
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class contact extends base {
    #[\Override]
    public function get_name(): string {
        return 'contact';
    }

    #[\Override]
    public function get_version(): int {
        return 1;
    }

    #[\Override]
    public function get_category(): string {
        return 'content';
    }

    #[\Override]
    public function get_icon(): string {
        return 't/email';
    }

    #[\Override]
    public function get_rules(): array {
        return ['R03', 'R04'];
    }

    #[\Override]
    public function get_props_schema(): array {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => self::heading_properties() + [
                'name' => ['type' => 'string', 'maxLength' => 120],
                'address' => ['type' => 'string', 'maxLength' => 400],
                'phone' => ['type' => 'string', 'maxLength' => 40, 'pattern' => '^\\+?[0-9][0-9 ()/-]{2,38}$'],
                'email' => ['type' => 'string', 'maxLength' => 254, 'pattern' => '^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$'],
                'hours' => ['type' => 'string', 'maxLength' => 300],
            ],
        ];
    }

    #[\Override]
    public function validate(\stdClass $props): array {
        foreach (['address', 'phone', 'email'] as $field) {
            if (trim((string) ($props->{$field} ?? '')) !== '') {
                return [];
            }
        }
        return [['path' => '/email', 'message' => 'At least one way of contact (address, telephone or e-mail) is required.']];
    }

    /**
     * Address of a telephone link: plus sign and digits only.
     *
     * @param string $phone Telephone number as entered.
     * @return string
     */
    public static function tel(string $phone): string {
        $plus = str_starts_with(trim($phone), '+') ? '+' : '';
        return 'tel:' . $plus . preg_replace('/\D+/', '', $phone);
    }

    #[\Override]
    public function export_for_template(\stdClass $props, render_context $context): array {
        [$level] = self::heading_levels($props);
        $lines = [];
        foreach (preg_split("/\R/u", trim((string) ($props->address ?? ''))) ?: [] as $line) {
            if (trim($line) !== '') {
                $lines[] = ['text' => trim($line)];
            }
        }
        $count = count($lines);
        foreach ($lines as $i => $line) {
            $lines[$i]['last'] = $i === $count - 1;
        }
        $phone = trim((string) ($props->phone ?? ''));
        $email = trim((string) ($props->email ?? ''));
        return [
            'heading' => trim((string) ($props->heading ?? '')),
            'level' => $level,
            'name' => trim((string) ($props->name ?? '')),
            'lines' => $lines,
            'haslines' => $lines !== [],
            'phone' => $phone,
            'phoneurl' => $phone === '' ? '' : self::tel($phone),
            'email' => $email,
            'emailurl' => $email === '' ? '' : 'mailto:' . $email,
            'hours' => trim((string) ($props->hours ?? '')),
        ];
    }

    #[\Override]
    public function get_headings(\stdClass $props, int $headingstart): array {
        return self::block_heading($props);
    }

    #[\Override]
    public function get_links(\stdClass $props): array {
        $links = [];
        if (trim((string) ($props->phone ?? '')) !== '') {
            $links[] = ['field' => '/phone', 'text' => $props->phone, 'url' => self::tel($props->phone), 'newwindow' => false];
        }
        if (trim((string) ($props->email ?? '')) !== '') {
            $links[] = ['field' => '/email', 'text' => $props->email, 'url' => 'mailto:' . $props->email, 'newwindow' => false];
        }
        return $links;
    }
}
