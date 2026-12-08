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

/**
 * Export of a builder page as ZIP package with page.json, manifest.json and media (ADR-0015 decision 10).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

use local_ltqbuilder\local\page_manager;
use local_ltqbuilder\local\transfer\exporter;

require_login();

$page = page_manager::get_page(required_param('id', PARAM_INT));
$context = $page->get_context();
require_capability('local/ltqbuilder:edit', $context);
\local_ltqbuilder\local\feature::require_enabled($context);

$revisionid = optional_param('revision', 0, PARAM_INT);
$revision = $revisionid ? page_manager::get_revision($page, $revisionid) : null;
$path = exporter::export($page, $revision);
\core\session\manager::write_close();
send_file($path, exporter::filename($page), 0, 0, false, true, 'application/zip');
