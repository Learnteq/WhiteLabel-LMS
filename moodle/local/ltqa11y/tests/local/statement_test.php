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

namespace local_ltqa11y\local;

use local_ltqa11y\hook\known_limitations;
use local_ltqa11y\tests\a11y_testcase;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../fixtures/a11y_testcase.php');

/**
 * Tests of the versions and the format of the accessibility statement (US-E18-005).
 *
 * @package    local_ltqa11y
 * @category   test
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(statement::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(limitations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(known_limitations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_ltqa11y\event\statement_published::class)]
final class statement_test extends a11y_testcase {
    /**
     * Saving creates a draft as the next version; publishing keeps earlier versions unchanged and triggers the event.
     */
    public function test_versioning(): void {
        global $USER;
        $this->assertNull(statement::get_current('en'));
        $draft = statement::save_draft('en', $this->complete_document(), (int) $USER->id);
        $this->assertSame(1, (int) $draft->version);
        $this->assertSame(statement::DRAFT, $draft->status);
        $this->assertNull(statement::get_current('en'));
        $this->assertFalse((bool) get_config('local_ltqa11y', 'haspublished'));

        $sink = $this->redirectEvents();
        $first = statement::publish('en', (int) $USER->id);
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(\local_ltqa11y\event\statement_published::class, $events[0]);
        $this->assertSame(['version' => 1, 'lang' => 'en'], $events[0]->other);
        $this->assertSame(1, (int) statement::get_current('en')->version);
        $this->assertTrue((bool) get_config('local_ltqa11y', 'haspublished'));

        // A change creates version 2 as draft; the published version 1 stays current and unchanged.
        $changed = $this->complete_document('en', ['entity' => 'Changed Academy']);
        $second = statement::save_draft('en', $changed, (int) $USER->id);
        $this->assertSame(2, (int) $second->version);
        $this->assertSame(1, (int) statement::get_current('en')->version);
        $this->assertSame('Changed Academy', statement::get_working_document('en')['entity']);
        statement::save_draft('en', $changed, (int) $USER->id);
        $this->assertCount(2, statement::get_versions('en'));
        statement::publish('en', (int) $USER->id);
        $this->assertSame(2, (int) statement::get_current('en')->version);
        $this->assertSame('Example Academy', statement::decode(statement::get_version('en', 1))['entity']);
        $this->assertSame($first->content, statement::get_version('en', 1)->content);

        // Without a draft nothing can be published; a discarded draft is gone.
        $this->expectException(\moodle_exception::class);
        statement::publish('en', (int) $USER->id);
    }

    /**
     * Discarding removes only the draft.
     */
    public function test_discard_draft(): void {
        global $USER;
        $this->publish_statement();
        statement::save_draft('en', $this->complete_document(), (int) $USER->id);
        $this->assertTrue(statement::discard_draft('en'));
        $this->assertFalse(statement::discard_draft('en'));
        $this->assertCount(1, statement::get_versions('en'));
    }

    /**
     * Every piece of mandatory information is checked before the publication.
     */
    public function test_mandatory_information(): void {
        global $USER;
        $this->assertSame([], statement::validate(statement::normalise($this->complete_document(), 'en')));
        $doc = statement::normalise($this->complete_document('en', [
            'entity' => '',
            'scope' => ' ',
            'standard' => '',
            'limitations' => [],
            'prepared' => ['date' => '', 'method' => 'selfassessment'],
            'feedback' => ['email' => ''],
            'enforcement' => ['body' => '', 'url' => '', 'email' => '', 'postaladdress' => ''],
        ]), 'en');
        $errors = statement::validate($doc);
        foreach (
            ['entity', 'scope', 'standard', 'prepared.date', 'feedback.email', 'enforcement.body', 'enforcement.url',
                'limitations'] as $path
        ) {
            $this->assertArrayHasKey($path, $errors, $path);
        }
        // A fully compliant site needs no limitation; an incomplete limitation is reported.
        $full = statement::normalise($this->complete_document('en', ['conformance' => 'full', 'limitations' => []]), 'en');
        $this->assertSame([], statement::validate($full));
        $partial = statement::normalise($this->complete_document('en', ['limitations' => [['title' => 'Video']]]), 'en');
        $this->assertSame(['limitations.0' => 'error:limitationincomplete'], statement::validate($partial));

        statement::save_draft('en', $doc, (int) $USER->id);
        try {
            statement::publish('en', (int) $USER->id);
            $this->fail('An incomplete statement must not be published.');
        } catch (\moodle_exception $e) {
            $this->assertSame('incomplete', $e->errorcode);
        }
        $this->assertNull(statement::get_current('en'));
    }

    /**
     * Normalisation drops unknown properties, casts values, cuts texts and rejects invalid dates and addresses.
     */
    public function test_normalise(): void {
        $doc = statement::normalise([
            'entity' => "  Academy\x07 ",
            'unknown' => 'dropped',
            'legalbasis' => 'invalid',
            'conformance' => 'none',
            'scope' => str_repeat('a', 3000),
            'prepared' => ['date' => '2026-02-30', 'reviewed' => '2026-11-30', 'method' => 'thirdparty'],
            'feedback' => ['email' => 'not an address', 'reportform' => false],
            'enforcement' => ['url' => 'javascript:alert(1)', 'email' => 'body@example.org'],
            'limitations' => [['title' => '', 'description' => ''], 'text', ['title' => 'T', 'description' => 'D',
                'reason' => 'invalid', 'component' => 'mod_forum']],
        ], 'en');
        $this->assertArrayNotHasKey('unknown', $doc);
        $this->assertSame('Academy', $doc['entity']);
        $this->assertSame('bitv', $doc['legalbasis']);
        $this->assertSame('none', $doc['conformance']);
        $this->assertSame(2000, \core_text::strlen($doc['scope']));
        $this->assertSame('', $doc['prepared']['date']);
        $this->assertSame('2026-11-30', $doc['prepared']['reviewed']);
        $this->assertSame('thirdparty', $doc['prepared']['method']);
        $this->assertSame('', $doc['feedback']['email']);
        $this->assertFalse($doc['feedback']['reportform']);
        $this->assertSame('', $doc['enforcement']['url']);
        $this->assertSame('body@example.org', $doc['enforcement']['email']);
        $this->assertCount(1, $doc['limitations']);
        $this->assertSame('noncompliance', $doc['limitations'][0]['reason']);
        $this->assertSame('mod_forum', $doc['limitations'][0]['component']);
        $this->assertSame(statement::SCHEMA_VERSION, $doc['schemaVersion']);
    }

    /**
     * The export follows the registered schema: required properties, enumerations and the schema version; documents
     * of another major version are rejected.
     */
    public function test_schema_export(): void {
        global $CFG;
        $record = $this->publish_statement();
        $exported = json_decode(statement::encode(statement::decode($record)), true);
        $schema = json_decode(file_get_contents($CFG->dirroot . '/local/ltqa11y' . statement::SCHEMA_FILE), true);
        $this->assertSame('ltq-a11y-statement/1.1.0/schema.json', $schema['$id']);
        $this->assertSame($schema['$id'], $exported['$schema']);
        $this->assertSame('1.1.0', $exported['schemaVersion']);
        foreach ($schema['required'] as $key) {
            $this->assertArrayHasKey($key, $exported, $key);
        }
        $this->assertEmpty(array_diff(array_keys($exported), array_keys($schema['properties'])));
        $this->assertSame(statement::LEGALBASES, $schema['properties']['legalbasis']['enum']);
        $this->assertSame(statement::CONFORMANCE, $schema['properties']['conformance']['enum']);
        $this->assertSame(statement::METHODS, $schema['properties']['prepared']['properties']['method']['enum']);
        $this->assertSame(statement::REASONS, $schema['$defs']['limitation']['properties']['reason']['enum']);
        foreach ($exported['limitations'] as $limitation) {
            $this->assertEmpty(array_diff($schema['$defs']['limitation']['required'], array_keys($limitation)));
        }
        foreach (statement::TEXTS as $path => $length) {
            $parts = explode('.', $path);
            $definition = count($parts) === 1 ? $schema['properties'][$parts[0]]
                : $schema['properties'][$parts[0]]['properties'][$parts[1]];
            $this->assertSame($length, $definition['maxLength'], $path);
        }

        $record->content = json_encode(['schemaVersion' => '2.0.0']);
        $this->expectException(\moodle_exception::class);
        statement::decode($record);
    }

    /**
     * Schema 1.1.0: for the BFSG the description of the service, how it meets the requirements and the market
     * surveillance authority are required; links to easy language and sign language are optional web addresses;
     * documents of version 1.0.0 stay readable (QA-Y0.1.0-007).
     */
    public function test_schema_1_1_fields(): void {
        global $USER, $PAGE;
        $doc = $this->complete_document('en', ['legalbasis' => 'bfsg']);
        $errors = statement::validate(statement::normalise($doc, 'en'));
        $this->assertSame('error:required', $errors['service.description']);
        $this->assertSame('error:required', $errors['service.compliance']);
        $this->assertSame('error:required', $errors['enforcement.marketsurveillance']);

        $doc['service'] = ['description' => 'Online courses.', 'compliance' => 'We follow EN 301 549.'];
        $doc['enforcement']['marketsurveillance'] = 'Market surveillance authority';
        $doc['enforcement']['marketsurveillanceurl'] = 'javascript:alert(1)';
        $doc['formats'] = ['easyread' => 'https://example.org/easy', 'signlanguage' => 'ftp://example.org/sign'];
        $normalised = statement::normalise($doc, 'en');
        $this->assertSame([], statement::validate($normalised));
        $this->assertSame('', $normalised['enforcement']['marketsurveillanceurl']);
        $this->assertSame('https://example.org/easy', $normalised['formats']['easyread']);
        $this->assertSame('', $normalised['formats']['signlanguage']);

        // The BITV basis does not need the information of the BFSG.
        $this->assertSame([], statement::validate(statement::normalise($this->complete_document(), 'en')));

        // A document of version 1.0.0 is read and gets the new properties empty.
        $old = (object) ['lang' => 'en', 'content' => json_encode(['schemaVersion' => '1.0.0', 'entity' => 'Old'])];
        $decoded = statement::decode($old);
        $this->assertSame('Old', $decoded['entity']);
        $this->assertSame(['description' => '', 'compliance' => ''], $decoded['service']);
        $this->assertSame(['easyread' => '', 'signlanguage' => ''], $decoded['formats']);

        // The page shows the new sections.
        statement::save_draft('en', $doc, (int) $USER->id);
        $record = statement::publish('en', (int) $USER->id);
        $html = $PAGE->get_renderer('core')->render_from_template(
            'local_ltqa11y/statement',
            (new \local_ltqa11y\output\statement_page($record))->export_for_template($PAGE->get_renderer('core'))
        );
        $this->assertStringContainsString('Online courses.', $html);
        $this->assertStringContainsString('Market surveillance authority', $html);
        $this->assertStringContainsString('href="https://example.org/easy"', $html);
    }

    /**
     * The current statement falls back to the default language of the site and then to any language.
     */
    public function test_language_fallback(): void {
        global $CFG;
        $this->assertSame('en', $CFG->lang);
        $this->publish_statement('en');
        $this->assertSame('en', statement::get_current('de')->lang);
        $this->assertNull(statement::get_current('de', false));
        $this->expectException(\invalid_parameter_exception::class);
        statement::save_draft('xx', $this->complete_document('xx'), 2);
    }

    /**
     * The suggestion adds the known limitations of the active components once; a plugin can add its own limitation
     * through the hook (AK2), and nothing is saved.
     */
    public function test_suggestion(): void {
        compat::override_for_testing(['mfa' => true, 'component:theme_ltq' => false, 'component:mod_choice' => true,
            'theme' => 'boost', 'core:authentication' => false, 'core:importmap' => false]);
        $doc = statement::suggest(statement::new_document('en'), 'en');
        $components = array_column($doc['limitations'], 'component');
        $this->assertContains('mod_choice', $components);
        $this->assertContains('core_courseformat', $components);
        $this->assertNotContains('tool_mfa', $components);
        $this->assertNotContains('theme_ltq', $components);
        $this->assertSame(count($components), $doc['added']);
        $this->assertSame(date('Y-m-d', compat::now()), $doc['prepared']['date']);
        unset($doc['added']);
        $again = statement::suggest($doc, 'en');
        $this->assertSame(0, $again['added']);
        $this->assertCount(count($components), $again['limitations']);

        compat::override_for_testing(['mfa' => false, 'component:theme_ltq' => true, 'component:mod_choice' => false]);
        $this->redirectHook(known_limitations::class, function (known_limitations $hook): void {
            $hook->add_limitation('mod_example', 'Drag and drop', 'Needs a pointing device in ' . $hook->get_lang() . '.');
            $hook->add_limitation('mod_example', '', 'Rejected without title.');
        });
        $this->assertDebuggingNotCalled();
        $doc = statement::suggest(statement::new_document('de'), 'de');
        $this->assertDebuggingCalled();
        $this->assertSame([[
            'component' => 'mod_example',
            'title' => 'Drag and drop',
            'description' => 'Needs a pointing device in de.',
            'reason' => 'noncompliance',
            'alternative' => '',
        ]], $doc['limitations']);
        $this->assertNull(statement::get_draft('de'));
        $this->assertSame([], statement::get_versions('de'));
    }

    /**
     * Built-in limitations of a configuration of the site.
     *
     * @param array $overrides Overrides of the feature detection.
     * @return array Component names of the entries.
     */
    private function builtin_components(array $overrides): array {
        compat::override_for_testing($overrides);
        $hook = new known_limitations('en');
        limitations::add_builtin($hook);
        return array_column($hook->get_limitations(), 'component');
    }

    /**
     * The built-in limitations depend on the active components, the theme of the site and the release of the core in
     * which a finding occurs, and use the language of the statement (QA-Y0.1.0-010).
     */
    public function test_builtin_limitations(): void {
        $all = ['mfa' => true, 'component:theme_ltq' => true, 'component:mod_choice' => true,
            'core:authentication' => true, 'core:importmap' => true];

        // Boost on the release with the multi-factor finding: error message, course index; choice only before 5.2.
        $this->assertSame(['tool_mfa', 'core_courseformat'], $this->builtin_components($all + ['theme' => 'boost']));
        $this->assertSame(
            ['mod_choice', 'core_courseformat'],
            $this->builtin_components(['core:authentication' => false, 'core:importmap' => false, 'theme' => 'boost'] + $all)
        );
        $this->assertSame(
            ['core_courseformat'],
            $this->builtin_components(['core:authentication' => false, 'theme' => 'boost'] + $all)
        );
        $this->assertSame(['core_courseformat'], $this->builtin_components(['mfa' => false, 'theme' => 'boost'] + $all));

        // Theme of the platform: only the dark notices, and only when the theme is installed.
        $this->assertSame(['theme_ltq'], $this->builtin_components($all + ['theme' => 'ltq']));
        $this->assertSame([], $this->builtin_components(['component:theme_ltq' => false, 'theme' => 'ltq'] + $all));

        // The footer link is no limitation any more: it is visible without opening the footer area.
        $this->assertNotContains('local_ltqa11y', $this->builtin_components($all + ['theme' => 'boost']));

        $this->builtin_components($all + ['theme' => 'boost']);
        $hook = new known_limitations('en');
        limitations::add_builtin($hook);
        $titles = array_column($hook->get_limitations(), 'title');
        $this->assertContains(get_string('limitation:mfaerror:title', 'local_ltqa11y'), $titles);
    }
}
