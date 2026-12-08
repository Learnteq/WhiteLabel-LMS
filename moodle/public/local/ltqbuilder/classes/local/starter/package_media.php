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

namespace local_ltqbuilder\local\starter;

use local_ltqbuilder\local\media;

/**
 * Media of a starter site package for the preview and the checks before installation.
 *
 * Files are read from the package folder and served by startermedia.php; nothing is stored in the File API, so the
 * preview creates no data (US-E12-011 AK1).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class package_media extends media {
    /** @var array Facts about the files indexed by name. */
    private array $facts = [];

    /**
     * Constructor.
     *
     * @param package $package Package.
     */
    public function __construct(
        /** @var package Package. */
        private readonly package $package,
    ) {
        parent::__construct(\context_system::instance(), 0);
    }

    #[\Override]
    public function get(string $filename, ?string $contenthash): ?array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        if (!array_key_exists($filename, $this->facts)) {
            $path = $this->package->media_path($filename);
            $facts = null;
            if ($path !== null) {
                $info = @getimagesize($path);
                $facts = [
                    'size' => (int) filesize($path),
                    'mimetype' => mimeinfo('type', $filename),
                    'width' => $info ? (int) $info[0] : 0,
                    'height' => $info ? (int) $info[1] : 0,
                    'contenthash' => sha1_file($path),
                ];
            }
            $this->facts[$filename] = $facts;
        }
        return $this->facts[$filename];
    }

    #[\Override]
    public function url(string $filename, string $contenthash): string {
        return (new \moodle_url('/local/ltqbuilder/startermedia.php', [
            'key' => $this->package->get_key(),
            'file' => $filename,
        ]))->out(false);
    }
}
