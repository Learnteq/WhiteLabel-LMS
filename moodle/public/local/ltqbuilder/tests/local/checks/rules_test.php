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

namespace local_ltqbuilder\local\checks;

use local_ltqbuilder\builder_setup;
use local_ltqbuilder\local\compat;
use local_ltqbuilder\local\media;
use local_ltqbuilder\local\tokens;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/builder_setup.php');

/**
 * Tests of the eleven accessibility rules, each with a passing and a failing document (ADR-0015 decision 9).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(checker::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(result::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(check_context::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r01_alt_text::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r02_contrast::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r03_headings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r04_link_text::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r05_media::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r06_text_on_image::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r07_motion::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r08_language::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r09_landmarks::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r10_login_block::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(rules\r11_budget::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(tokens::class)]
final class rules_test extends \advanced_testcase {
    use builder_setup;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->use_hooks();
        compat::override_for_testing(['themeinuse' => false]);
    }

    #[\Override]
    protected function tearDown(): void {
        compat::override_for_testing(null);
        \local_ltqbuilder\local\registry::reset();
        parent::tearDown();
    }

    /**
     * Findings of one rule.
     *
     * @param \stdClass $doc Document.
     * @param string $rule Rule identifier.
     * @param string $kind Kind of the page.
     * @param media|null $media Media.
     * @return array[]
     */
    private static function findings(\stdClass $doc, string $rule, string $kind = 'frontpage', ?media $media = null): array {
        $result = checker::run_document($kind, '', $doc, $media);
        return array_values(array_filter($result->get_findings(), fn($f) => $f['rule'] === $rule));
    }

    /**
     * Messages of findings.
     *
     * @param array[] $findings Findings.
     * @return string[]
     */
    private static function messages(array $findings): array {
        return array_column($findings, 'message');
    }

    public function test_valid_page_passes_all_rules(): void {
        $result = checker::run_document('frontpage', '', self::valid_doc());
        $this->assertSame([], $result->get_findings());
        $this->assertSame(result::RULES, $result->get_passed_rules());
        $this->assertFalse($result->has_errors());
    }

    public function test_r01_alt_text(): void {
        $ok = self::doc([
            self::block('image', ['file' => 'campus.webp', 'alt' => 'Students in the library', 'decorative' => false]),
            self::block('image', ['file' => 'pattern.webp', 'decorative' => true]),
        ]);
        $this->assertSame([], self::findings($ok, 'R01'));
        $bad = self::doc([
            self::block('image', ['file' => 'campus.webp', 'alt' => ' ', 'decorative' => false]),
            self::block('image', ['file' => 'campus.webp', 'alt' => 'campus', 'decorative' => false]),
            self::block('image', ['file' => 'x.png', 'alt' => 'IMG_2041.JPG', 'decorative' => false]),
            self::block('hero', ['heading' => 'Hi', 'image' => ['file' => 'h.webp', 'decorative' => false]]),
            self::block('image', ['file' => 'x.png', 'alt' => 'Bild', 'decorative' => false]),
        ]);
        $findings = self::findings($bad, 'R01');
        $this->assertSame(['r01_missing', 'r01_filename', 'r01_filename', 'r01_missing', 'r01_generic'], self::messages($findings));
        $this->assertSame(result::ERROR, $findings[0]['severity']);
        $this->assertSame(result::WARNING, $findings[4]['severity']);
        $this->assertSame('/sections/0/columns/0/blocks/0/props/alt', $findings[0]['pointer']);
        $this->assertSame('/sections/0/columns/0/blocks/3/props/image/alt', $findings[3]['pointer']);
        $this->assertSame(1, $findings[0]['section']);
        $this->assertSame(4, $findings[3]['position']);
        $this->assertSame('hero', $findings[3]['blocktype']);
    }

    public function test_r02_contrast(): void {
        $ok = self::doc(
            [self::block('button', ['label' => 'Browse courses', 'url' => '/course/', 'variant' => 'secondary'], 2)],
            ['background' => 'brand']
        );
        $this->assertSame([], self::findings($ok, 'R02'));
        $bad = self::doc(
            [self::block('button', ['label' => 'Browse courses', 'url' => '/course/', 'variant' => 'primary'], 2)],
            ['background' => 'brand']
        );
        $findings = self::findings($bad, 'R02');
        $this->assertCount(1, $findings);
        $this->assertSame('r02_block', $findings[0]['message']);
        $this->assertSame('/sections/0/columns/0/blocks/0/props/variant', $findings[0]['pointer']);
        $this->assertSame('1.00', $findings[0]['params']['ratio'], 'A primary button on the brand background has no boundary.');
        $this->assertStringContainsString('3.0:1', result::message($findings[0]));
    }

    public function test_r02_uses_theme_tokens_when_the_theme_applies(): void {
        if (!class_exists('\theme_ltq\api\palette')) {
            $this->markTestSkipped('theme_ltq is not installed.');
        }
        global $CFG;
        compat::override_for_testing(['themeinuse' => true]);
        set_config('brandcolour', '#ffd400', 'theme_ltq');
        \theme_ltq\api\palette::reset();
        $this->assertSame(\theme_ltq\api\palette::colour('ltq-color-action-primary-bg', 'light'), tokens::colour('brand', 'light'));
        $this->assertNotSame('#4164ed', tokens::colour('brand', 'light'));
        \theme_ltq\api\palette::reset();
        $this->assertNotEmpty($CFG->wwwroot);
    }

    public function test_tokens_contrast(): void {
        $this->assertEqualsWithDelta(21.0, tokens::contrast('#000000', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(1.0, tokens::contrast('#777777', '#777777'), 0.01);
        $this->assertGreaterThanOrEqual(4.5, tokens::contrast_on_overlay('#ffffff', '#000000a6'));
        $this->assertLessThan(4.5, tokens::contrast_on_overlay('#ffffff', '#00000033'));
        $this->expectException(\coding_exception::class);
        tokens::colour('purple', 'light');
    }

    public function test_r03_headings(): void {
        $ok = self::doc([
            self::block('hero', ['heading' => 'Welcome']),
            self::block('heading', ['text' => 'Programmes', 'level' => 3]),
            self::block('cardgrid', ['heading' => 'Start', 'level' => 2, 'items' => [['title' => 'Students']]]),
            self::block('text', ['html' => '<h4>Details</h4>']),
        ]);
        $this->assertSame([], self::findings($ok, 'R03'));
        $skipped = self::doc([
            self::block('hero', ['heading' => 'Welcome']),
            self::block('heading', ['text' => 'Figures', 'level' => 4]),
        ]);
        $findings = self::findings($skipped, 'R03');
        $this->assertSame(['r03_skipped'], self::messages($findings));
        $this->assertSame(3, $findings[0]['params']['suggestion']);
        $this->assertSame('/sections/0/columns/0/blocks/1/props/level', $findings[0]['pointer']);
        $h1 = self::doc([self::block('heading', ['text' => 'Title', 'level' => 1])]);
        $this->assertSame(['r03_h1layout'], self::messages(self::findings($h1, 'R03')));
        $twoh1 = self::doc([
            self::block('hero', ['heading' => 'One']),
            self::block('heading', ['text' => 'Two', 'level' => 1]),
        ], [], 1);
        $this->assertSame(['r03_h1multiple'], self::messages(self::findings($twoh1, 'R03', 'landing')));
    }

    /**
     * Slot pages get their first level heading from the layout, so the document must start at level 2
     * (QA-B0.1.0-013).
     */
    public function test_r03_layout_provides_h1_on_slot_pages(): void {
        $doc = self::doc([self::block('hero', ['heading' => 'Welcome'])], [], 1);
        foreach (['frontpage', 'login'] as $kind) {
            $findings = self::findings($doc, 'R03', $kind);
            $this->assertSame(['r03_layoutstart'], self::messages($findings), $kind);
            $this->assertSame(result::ERROR, $findings[0]['severity']);
            $this->assertSame('/meta/headingStart', $findings[0]['pointer']);
            $this->assertSame(2, $findings[0]['params']['suggestion']);
            $this->assertSame([], self::findings(self::doc([self::block('hero', ['heading' => 'Welcome'])]), 'R03', $kind));
        }
        $this->assertSame([], self::findings($doc, 'R03', 'landing'), 'Landing pages bring their own first level heading.');
    }

    /**
     * Headings without visible text are errors (QA-B0.1.0-020); course names of the course list are filled per
     * request and not checked.
     */
    public function test_r03_empty_headings(): void {
        $doc = self::doc([
            self::block('hero', ['heading' => ' ']),
            self::block('heading', ['text' => "\t", 'level' => 2]),
            self::block('cardgrid', ['heading' => 'Start', 'level' => 2, 'items' => [['title' => '  ']]]),
            self::block('text', ['html' => '<h3> </h3>']),
            self::block('courselist', ['source' => 'category', 'categoryid' => 1, 'heading' => 'Courses', 'level' => 2]),
        ]);
        $findings = self::findings($doc, 'R03');
        $this->assertSame(['r03_empty', 'r03_empty', 'r03_empty', 'r03_empty'], self::messages($findings));
        $this->assertSame(
            ['/props/heading', '/props/level', '/props/items/0/title', '/props/html'],
            array_map(fn($f) => substr($f['pointer'], strpos($f['pointer'], '/props')), $findings)
        );
    }

    public function test_r04_link_text(): void {
        $ok = self::doc([
            self::block('button', ['label' => 'Register for the summer school', 'url' => '/login/signup.php',
                'newwindow' => true], 2),
            self::block('text', ['html' => '<p>See the <a href="/course/">course catalogue</a>.</p>']),
        ]);
        $this->assertSame([], self::findings($ok, 'R04'));
        $bad = self::doc([
            self::block('button', ['label' => 'Click here', 'url' => '/a'], 2),
            self::block('text', ['html' => '<p><a href="/b"> </a> <a href="/c" target="_blank">Programme</a></p>']),
            self::block('cardgrid', ['items' => [['title' => 'Programme', 'url' => '/d']]]),
        ]);
        $findings = self::findings($bad, 'R04');
        $this->assertSame(['r04_generic', 'r04_empty', 'r04_newwindow', 'r04_ambiguous'], self::messages($findings));
        $this->assertSame([result::ERROR, result::ERROR, result::WARNING, result::WARNING], array_column($findings, 'severity'));
    }

    public function test_r05_media(): void {
        $ok = self::doc([
            self::block('local_ltqfixture_media', ['kind' => 'video', 'captions' => true]),
            self::block('local_ltqfixture_media', ['kind' => 'video', 'nospeech' => true]),
            self::block('local_ltqfixture_media', ['kind' => 'audio', 'transcript' => true]),
        ]);
        $this->assertSame([], self::findings($ok, 'R05'));
        $bad = self::doc([
            self::block('local_ltqfixture_media', ['kind' => 'video']),
            self::block('local_ltqfixture_media', ['kind' => 'audio', 'captions' => true]),
        ]);
        $this->assertSame(['r05_captions', 'r05_transcript'], self::messages(self::findings($bad, 'R05')));
    }

    public function test_r06_text_on_image(): void {
        $ok = self::doc([
            self::block('hero', ['heading' => 'A', 'image' => ['file' => 'h.webp', 'decorative' => true], 'overlay' => 'scrim']),
            self::block('hero', ['heading' => 'B', 'image' => ['file' => 'h.webp', 'decorative' => true], 'overlay' => 'surface']),
        ]);
        $this->assertSame([], self::findings($ok, 'R06'));
        $bad = self::doc([self::block('hero', ['heading' => 'A', 'image' => ['file' => 'h.webp', 'decorative' => true],
            'overlay' => 'none'])]);
        $findings = self::findings($bad, 'R06');
        $this->assertSame(['r06_nooverlay'], self::messages($findings));
        $this->assertSame('/sections/0/columns/0/blocks/0/props/overlay', $findings[0]['pointer']);
    }

    public function test_r07_motion(): void {
        $ok = self::doc([
            self::block('local_ltqfixture_media', ['autoplay' => false, 'duration' => 30]),
            self::block('local_ltqfixture_media', ['autoplay' => true, 'reducedmotion' => true, 'duration' => 4]),
            self::block('local_ltqfixture_media', ['autoplay' => true, 'reducedmotion' => true, 'duration' => 30,
                'pausable' => true]),
        ]);
        $this->assertSame([], self::findings($ok, 'R07'));
        $bad = self::doc([
            self::block('local_ltqfixture_media', ['autoplay' => true, 'duration' => 3]),
            self::block('local_ltqfixture_media', ['autoplay' => true, 'reducedmotion' => true, 'duration' => 6]),
        ]);
        $this->assertSame(['r07_reducedmotion', 'r07_pause'], self::messages(self::findings($bad, 'R07')));
    }

    public function test_r08_language(): void {
        $this->assertSame([], self::findings(self::valid_doc(), 'R08'));
        $doc = self::valid_doc();
        $doc->meta->lang = 'xx';
        $doc->sections[0]->columns[0]->blocks[0]->lang = 'xx';
        $findings = checker::run_document('frontpage', 'en', $doc)->get_findings();
        $r08 = array_values(array_filter($findings, fn($f) => $f['rule'] === 'R08'));
        $this->assertSame(['r08_notinstalled', 'r08_mismatch', 'r08_redundant'], self::messages($r08));
        $this->assertSame([result::WARNING], array_values(array_unique(array_column($r08, 'severity'))));
    }

    public function test_r09_landmarks(): void {
        $this->assertSame([], self::findings(self::valid_doc(), 'R09'));
        $this->assertSame([], self::findings(self::doc([], ['landmark' => false, 'label' => '']), 'R09'));
        $noname = self::doc([], ['label' => '']);
        $findings = self::findings($noname, 'R09');
        $this->assertSame(['r09_noname'], self::messages($findings));
        $this->assertSame('/sections/0/label', $findings[0]['pointer']);
        $twice = self::valid_doc();
        $second = clone $twice->sections[0];
        $second->id = \local_ltqbuilder\local\document\document::uuid();
        $second->columns = [(object) ['span' => 12, 'blocks' => []]];
        $twice->sections[] = $second;
        $this->assertSame(['r09_duplicate'], self::messages(self::findings($twice, 'R09')));
    }

    public function test_r10_login_block(): void {
        $login = self::doc([self::block('local_ltqfixture_loginform', [])]);
        $this->assertSame([], self::findings($login, 'R10', 'login'));
        $this->assertSame(['r10_missing'], self::messages(self::findings(self::valid_doc(), 'R10', 'login')));
        $this->assertSame(['r10_wrongpage'], self::messages(self::findings($login, 'R10', 'frontpage')));
        $twice = self::doc([self::block('local_ltqfixture_loginform', []), self::block('local_ltqfixture_loginform', [])]);
        $this->assertSame(['r10_multiple'], self::messages(self::findings($twice, 'R10', 'login')));
    }

    public function test_r11_budget(): void {
        global $USER;
        $this->setAdminUser();
        $page = $this->create_frontpage();
        $context = \context_system::instance();
        $fs = get_file_storage();
        $record = ['contextid' => $context->id, 'component' => 'local_ltqbuilder', 'filearea' => 'media',
            'itemid' => $page->get('id'), 'filepath' => '/', 'userid' => $USER->id];
        $fs->create_file_from_string($record + ['filename' => 'small.webp'], str_repeat('a', 1000));
        $fs->create_file_from_string($record + ['filename' => 'large.webp'], str_repeat('a', 160000));
        $media = new media($context, (int) $page->get('id'));

        $ok = self::doc([
            self::block('hero', ['heading' => 'A', 'image' => ['file' => 'small.webp', 'decorative' => true]]),
            self::block('courselist', ['source' => 'category', 'categoryid' => 1]),
        ]);
        $media->stamp($ok);
        $this->assertSame([], self::findings($ok, 'R11', 'frontpage', $media));
        $blocks = [
            self::block('hero', ['heading' => 'A', 'image' => ['file' => 'large.webp', 'decorative' => true]]),
            self::block('image', ['file' => 'missing.webp', 'decorative' => true]),
        ];
        for ($i = 0; $i < 4; $i++) {
            $blocks[] = self::block('courselist', ['source' => 'category', 'categoryid' => 1]);
        }
        for ($i = 0; $i < 36; $i++) {
            $blocks[] = self::block('heading', ['text' => 'H' . $i, 'level' => 2]);
        }
        $bad = self::doc($blocks);
        $media->stamp($bad);
        $findings = self::findings($bad, 'R11', 'frontpage', $media);
        $this->assertSame(['r11_image', 'r11_missingfile', 'r11_heavy', 'r11_blocks'], self::messages($findings));
        $this->assertSame([result::WARNING], array_values(array_unique(array_column($findings, 'severity'))));
    }

    public function test_unavailable_block_is_reported(): void {
        $doc = self::doc([self::block('local_gone_widget', [])]);
        $result = checker::run_document('frontpage', '', $doc);
        $this->assertSame(['unavailable'], self::messages($result->get_findings()));
        $this->assertSame(result::WARNING, $result->get_findings()[0]['severity']);
        $this->assertFalse($result->has_errors());
    }

    public function test_result_round_trip(): void {
        $doc = self::doc([self::block('image', ['file' => 'a.webp', 'decorative' => false])]);
        $result = checker::run_document('frontpage', '', $doc);
        $copy = result::from_json(json_encode($result->to_array()));
        $this->assertSame($result->get_findings(), $copy->get_findings());
        $this->assertSame(1, $copy->count_errors());
        $this->assertNull(result::from_json('{}'));
        $this->assertNull(result::from_json(null));
        $this->assertNotSame('', result::message($copy->get_findings()[0]));
    }
}
