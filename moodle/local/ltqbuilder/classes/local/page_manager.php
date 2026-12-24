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

namespace local_ltqbuilder\local;

use local_ltqbuilder\event\page_created;
use local_ltqbuilder\event\page_deleted;
use local_ltqbuilder\event\page_published;
use local_ltqbuilder\event\page_unpublished;
use local_ltqbuilder\event\revision_created;
use local_ltqbuilder\event\revision_restored;
use local_ltqbuilder\local\checks\checker;
use local_ltqbuilder\local\checks\result;
use local_ltqbuilder\local\document\document;
use local_ltqbuilder\local\document\invalid_document_exception;
use local_ltqbuilder\local\starter\installer;
use local_ltqbuilder\persistent\lock;
use local_ltqbuilder\persistent\page;
use local_ltqbuilder\persistent\revision;

/**
 * Pages, revisions, edit locks and the publication workflow (ADR-0015 decision 5, US-E13-007, US-E13-008).
 *
 * Revisions are immutable: every save creates a new revision, restoring creates a new revision. Publishing is
 * refused while the accessibility checks report errors (ADR-0015 decision 9). Capability checks are the duty of
 * the caller (pages and web services); this class enforces locks, conflicts and checks.
 *
 * Changes of a page (lock, save, restore, publish) are serialised per page with the lock factory of the core
 * (\core\lock\lock_config). Inside that critical section the page is read again, so a decision is never based on a
 * stale draft pointer or lock (QA-B0.1.0-010).
 *
 * @package    local_ltqbuilder
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page_manager {
    /** @var int Lifetime of an edit lock in seconds, extended on activity. */
    public const LOCK_DURATION = 1800;

    /** @var int Revisions kept per page. */
    public const KEEP_REVISIONS = 50;

    /** @var int Days during which formerly published revisions are kept in any case. */
    public const KEEP_PUBLISHED_DAYS = 90;

    /** @var int Seconds to wait for the critical section of a page. */
    public const MUTEX_TIMEOUT = 10;

    /**
     * Create a page with a first draft revision.
     *
     * @param \context $context System, category or course context.
     * @param string $kind Kind of the page.
     * @param string $lang Language, empty for all languages.
     * @param \stdClass $document First document.
     * @param int $userid Author.
     * @param string $slug Path of a landing page.
     * @return page
     * @throws \moodle_exception pageexists, documentinvalid
     */
    public static function create_page(
        \context $context,
        string $kind,
        string $lang,
        \stdClass $document,
        int $userid,
        string $slug = ''
    ): page {
        global $DB;
        if (
            page::record_exists_select(
                'contextid = :contextid AND kind = :kind AND slug = :slug AND lang = :lang',
                ['contextid' => $context->id, 'kind' => $kind, 'slug' => $slug, 'lang' => $lang]
            )
        ) {
            throw new \moodle_exception('pageexists', 'local_ltqbuilder');
        }
        $doc = self::prepare($document, $context);
        $transaction = $DB->start_delegated_transaction();
        $page = new page(0, (object) [
            'uuid' => document::uuid(),
            'contextid' => $context->id,
            'kind' => $kind,
            'slug' => $slug,
            'lang' => $lang,
            'visibility' => 'public',
            'provenance' => 'human',
        ]);
        $page->create();
        (new media($context, (int) $page->get('id')))->stamp($doc);
        $revision = self::add_revision($page, $doc, $userid, null);
        $page->set('draftrevid', $revision->get('id'));
        $page->update();
        $transaction->allow_commit();

        page_created::create([
            'context' => $context,
            'objectid' => $page->get('id'),
            'other' => ['pageuuid' => $page->get('uuid'), 'kind' => $kind, 'slug' => $slug],
        ])->trigger();
        self::trigger_revision_created($page, $revision);
        return $page;
    }

    /**
     * Page by id.
     *
     * @param int $id Page id.
     * @return page
     * @throws \moodle_exception invalidpage
     */
    public static function get_page(int $id): page {
        $page = page::get_record(['id' => $id]);
        if (!$page) {
            throw new \moodle_exception('invalidpage', 'local_ltqbuilder');
        }
        return $page;
    }

    /**
     * Page of a kind in a context for the current or a given language. A page for the language wins over a page
     * for all languages.
     *
     * @param \context $context Context.
     * @param string $kind Kind.
     * @param string|null $lang Language, the current language if null.
     * @param bool $published Only pages with a published revision.
     * @return page|null
     */
    public static function find_page(\context $context, string $kind, ?string $lang = null, bool $published = false): ?page {
        $lang = $lang ?? current_language();
        foreach ([$lang, ''] as $candidate) {
            $page = page::get_record(['contextid' => $context->id, 'kind' => $kind, 'slug' => '', 'lang' => $candidate]);
            if ($page && (!$published || $page->get('publishedrevid'))) {
                return $page;
            }
        }
        return null;
    }

    /**
     * Latest revision of a page.
     *
     * @param page $page Page.
     * @return revision|null
     */
    public static function get_draft(page $page): ?revision {
        $id = (int) $page->get('draftrevid');
        return $id ? (revision::get_record(['id' => $id, 'pageid' => $page->get('id')]) ?: null) : null;
    }

    /**
     * Published revision of a page.
     *
     * @param page $page Page.
     * @return revision|null
     */
    public static function get_published(page $page): ?revision {
        $id = (int) $page->get('publishedrevid');
        return $id ? (revision::get_record(['id' => $id, 'pageid' => $page->get('id')]) ?: null) : null;
    }

    /**
     * Revision of a page by id.
     *
     * @param page $page Page.
     * @param int $revisionid Revision id.
     * @return revision
     * @throws \moodle_exception invalidrevision
     */
    public static function get_revision(page $page, int $revisionid): revision {
        $revision = revision::get_record(['id' => $revisionid, 'pageid' => $page->get('id')]);
        if (!$revision) {
            throw new \moodle_exception('invalidrevision', 'local_ltqbuilder');
        }
        return $revision;
    }

    /**
     * Revisions of a page, newest first.
     *
     * @param page $page Page.
     * @return revision[]
     */
    public static function get_revisions(page $page): array {
        return revision::get_records(['pageid' => $page->get('id')], 'id', 'DESC');
    }

    /**
     * Decode, migrate, validate and clean a submitted document.
     *
     * @param string|\stdClass $document JSON text or decoded document.
     * @param \context $context Context of the page.
     * @return \stdClass Document in the current version.
     * @throws invalid_document_exception If the document does not follow the schema.
     */
    public static function prepare(string|\stdClass $document, \context $context): \stdClass {
        try {
            $doc = is_string($document) ? document::decode($document) : document::copy($document);
            document::migrate($doc);
        } catch (\moodle_exception $e) {
            throw new invalid_document_exception([['path' => '/', 'message' => $e->getMessage()]]);
        }
        $errors = document::validate($doc);
        if ($errors) {
            throw new invalid_document_exception($errors);
        }
        document::sanitise($doc, $context);
        return $doc;
    }

    /**
     * Document of a revision in the current version, migrated in memory.
     *
     * @param revision $revision Revision.
     * @return \stdClass
     */
    public static function load_document(revision $revision): \stdClass {
        $doc = document::decode($revision->get('document'));
        document::migrate($doc);
        return $doc;
    }

    /**
     * Save a document as new draft revision.
     *
     * @param page $page Page.
     * @param string|\stdClass $document Document.
     * @param int $userid Author, who must hold the edit lock.
     * @param int|null $baserevisionid Revision the editor started from, to detect parallel changes. Pages and web
     *     services always pass it; null is meant for internal callers only.
     * @return revision
     * @throws \moodle_exception locked, conflict, documentinvalid
     */
    public static function save_draft(page $page, string|\stdClass $document, int $userid, ?int $baserevisionid = null): revision {
        $doc = self::prepare($document, $page->get_context());
        $revision = self::critical($page, function () use ($page, $doc, $userid, $baserevisionid): revision {
            global $DB;
            self::acquire_lock_locked($page, $userid, time());
            if ($baserevisionid !== null && $baserevisionid !== (int) $page->get('draftrevid')) {
                throw new \moodle_exception('conflict', 'local_ltqbuilder');
            }
            $transaction = $DB->start_delegated_transaction();
            (new media($page->get_context(), (int) $page->get('id')))->stamp($doc);
            $revision = self::add_revision($page, $doc, $userid, null);
            self::move_draft_pointer($page, (int) $revision->get('id'));
            $transaction->allow_commit();
            return $revision;
        });
        self::trigger_revision_created($page, $revision);
        return $revision;
    }

    /**
     * Check before a save that the person holds or can take the lock and that nobody saved in the meantime, so a
     * form can refuse early, before it changes the working area of the media.
     *
     * @param page $page Page.
     * @param int $userid Person.
     * @param int $baserevisionid Revision the editor started from.
     * @return void
     * @throws \moodle_exception locked, conflict
     */
    public static function require_saveable(page $page, int $userid, int $baserevisionid): void {
        self::critical($page, function () use ($page, $userid, $baserevisionid): void {
            self::acquire_lock_locked($page, $userid, time());
            if ($baserevisionid !== (int) $page->get('draftrevid')) {
                throw new \moodle_exception('conflict', 'local_ltqbuilder');
            }
        });
    }

    /**
     * Run a change of a page in its critical section, with the page read again from the database.
     *
     * @param page $page Page, refreshed in place.
     * @param callable $callback Change.
     * @return mixed Result of the callback.
     * @throws \moodle_exception locktimeout if another request keeps the section busy.
     */
    private static function critical(page $page, callable $callback): mixed {
        $factory = \core\lock\lock_config::get_lock_factory('local_ltqbuilder');
        $mutex = $factory->get_lock('page_' . $page->get('id'), self::MUTEX_TIMEOUT);
        if (!$mutex) {
            throw new \moodle_exception('locktimeout', 'local_ltqbuilder');
        }
        try {
            $page->read();
            return $callback();
        } finally {
            $mutex->release();
        }
    }

    /**
     * Point the draft of a page to a new revision, only if the pointer did not change since the page was read.
     *
     * @param page $page Page as read inside the critical section.
     * @param int $revisionid New draft revision.
     * @return void
     * @throws \moodle_exception conflict
     */
    private static function move_draft_pointer(page $page, int $revisionid): void {
        global $DB;
        $expected = (int) $page->get('draftrevid');
        $current = (int) $DB->get_field(page::TABLE, 'draftrevid', ['id' => $page->get('id')], MUST_EXIST);
        if ($current !== $expected) {
            throw new \moodle_exception('conflict', 'local_ltqbuilder');
        }
        $page->set('draftrevid', $revisionid);
        $page->update();
    }

    /**
     * Run the accessibility checks on a revision.
     *
     * The result is not stored: reading a page must not change revisions (QA-B0.1.0-015). Results are stored when a
     * revision is created and when it is published.
     *
     * @param page $page Page.
     * @param revision|null $revision Revision, the latest if null.
     * @return result
     */
    public static function check(page $page, ?revision $revision = null): result {
        $revision = $revision ?? self::get_draft($page);
        if ($revision === null) {
            throw new \moodle_exception('invalidrevision', 'local_ltqbuilder');
        }
        return checker::run($page, self::load_document($revision));
    }

    /**
     * Publish the latest revision.
     *
     * The person publishes the revision they checked: if another revision was saved in the meantime, publishing
     * fails with conflict (QA-B0.1.0-009).
     *
     * @param page $page Page.
     * @param int $userid Person who publishes.
     * @param int|null $revisionid Revision the person checked and wants to publish. Pages and web services always
     *     pass it; null publishes the latest revision and is meant for internal callers only.
     * @return revision Published revision.
     * @throws \moodle_exception locked, conflict, publishblocked, invalidrevision
     */
    public static function publish(page $page, int $userid, ?int $revisionid = null): revision {
        [$draft, $changed] = self::critical($page, function () use ($page, $userid, $revisionid): array {
            global $DB;
            $draft = self::get_draft($page);
            if ($draft === null) {
                throw new \moodle_exception('invalidrevision', 'local_ltqbuilder');
            }
            if ($revisionid !== null && $revisionid !== (int) $draft->get('id')) {
                throw new \moodle_exception('conflict', 'local_ltqbuilder');
            }
            $holder = self::get_lock($page);
            if ($holder !== null && (int) $holder->get('userid') !== $userid) {
                throw self::locked_exception($holder);
            }
            $result = self::check($page, $draft);
            if ($result->has_errors()) {
                throw new \moodle_exception('publishblocked', 'local_ltqbuilder', '', $result->count_errors());
            }
            if ((int) $page->get('publishedrevid') === (int) $draft->get('id')) {
                return [$draft, false];
            }
            $transaction = $DB->start_delegated_transaction();
            $previous = self::get_published($page);
            if ($previous !== null) {
                $previous->set('status', revision::ARCHIVED);
                $previous->update();
            }
            // The result at the time of publication decides which blocks the page shows (see page_html).
            $draft->set('checkresult', json_encode($result->to_array()));
            $draft->set('status', revision::PUBLISHED);
            $draft->update();
            $page->set('publishedrevid', $draft->get('id'));
            $page->update();
            $transaction->allow_commit();
            return [$draft, true];
        });
        if (!$changed) {
            return $draft;
        }

        \cache_helper::purge_by_event('local_ltqbuilder_pages_changed');
        page_published::create([
            'context' => $page->get_context(),
            'objectid' => $page->get('id'),
            'other' => ['pageuuid' => $page->get('uuid'), 'revisionid' => (int) $draft->get('id')],
        ])->trigger();
        return $draft;
    }

    /**
     * Withdraw the publication of a page: the published revision is archived and the slot shows the output of the
     * core again. Revisions stay.
     *
     * @param page $page Page.
     * @param int $userid Person who withdraws.
     * @return void
     * @throws \moodle_exception locked
     */
    public static function withdraw(page $page, int $userid): void {
        $changed = self::critical($page, function () use ($page, $userid): bool {
            global $DB;
            $holder = self::get_lock($page);
            if ($holder !== null && (int) $holder->get('userid') !== $userid) {
                throw self::locked_exception($holder);
            }
            $published = self::get_published($page);
            if ($published === null) {
                return false;
            }
            $transaction = $DB->start_delegated_transaction();
            $published->set('status', revision::ARCHIVED);
            $published->update();
            $page->set('publishedrevid', null);
            $page->update();
            $transaction->allow_commit();
            return true;
        });
        if ($changed) {
            \cache_helper::purge_by_event('local_ltqbuilder_pages_changed');
            page_unpublished::create([
                'context' => $page->get_context(),
                'objectid' => $page->get('id'),
                'other' => ['pageuuid' => $page->get('uuid')],
            ])->trigger();
        }
    }

    /**
     * Delete a page with its revisions, lock and media.
     *
     * @param page $page Page.
     * @param int $userid Person who deletes.
     * @return void
     * @throws \moodle_exception locked
     */
    public static function delete_page(page $page, int $userid): void {
        $context = $page->get_context();
        $id = (int) $page->get('id');
        $uuid = (string) $page->get('uuid');
        $kind = (string) $page->get('kind');
        $slug = (string) $page->get('slug');
        self::critical($page, function () use ($page, $userid, $id): void {
            global $DB;
            $holder = self::get_lock($page);
            if ($holder !== null && (int) $holder->get('userid') !== $userid) {
                throw self::locked_exception($holder);
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records(lock::TABLE, ['pageid' => $id]);
            $page->set('publishedrevid', null);
            $page->set('draftrevid', null);
            $page->update();
            $DB->delete_records(revision::TABLE, ['pageid' => $id]);
            $page->delete();
            $transaction->allow_commit();
        });
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'local_ltqbuilder', media::FILEAREA, $id);
        $fs->delete_area_files($context->id, 'local_ltqbuilder', media::REVISIONAREA, $id);
        \cache_helper::purge_by_event('local_ltqbuilder_pages_changed');
        page_deleted::create([
            'context' => $context,
            'objectid' => $id,
            'other' => ['pageuuid' => $uuid, 'kind' => $kind, 'slug' => $slug],
        ])->trigger();
    }

    /**
     * Restore a revision as a new draft revision. No revision is overwritten (US-E13-007 AK3).
     *
     * @param page $page Page.
     * @param int $revisionid Revision to restore.
     * @param int $userid Person who restores.
     * @return revision New revision.
     * @throws \moodle_exception locked, invalidrevision
     */
    public static function restore(page $page, int $revisionid, int $userid): revision {
        $source = self::get_revision($page, $revisionid);
        $doc = self::load_document($source);
        $revision = self::critical($page, function () use ($page, $doc, $userid, $source): revision {
            global $DB;
            $holder = self::get_lock($page);
            if ($holder !== null && (int) $holder->get('userid') !== $userid) {
                throw self::locked_exception($holder);
            }
            $transaction = $DB->start_delegated_transaction();
            $revision = self::add_revision($page, $doc, $userid, (int) $source->get('id'));
            self::move_draft_pointer($page, (int) $revision->get('id'));
            $transaction->allow_commit();
            return $revision;
        });
        revision_restored::create([
            'context' => $page->get_context(),
            'objectid' => $revision->get('id'),
            'other' => [
                'pageuuid' => $page->get('uuid'),
                'revisionid' => (int) $revision->get('id'),
                'restoredfrom' => (int) $source->get('id'),
            ],
        ])->trigger();
        return $revision;
    }

    /**
     * Write a migrated document back as new system revision (author 0), keeping the status of the source.
     *
     * @param page $page Page.
     * @param revision $source Revision whose document was migrated.
     * @param \stdClass $doc Migrated document.
     * @return revision
     */
    public static function write_system_revision(page $page, revision $source, \stdClass $doc): revision {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $revision = self::add_revision($page, $doc, 0, (int) $source->get('id'));
        $ispublished = (int) $page->get('publishedrevid') === (int) $source->get('id');
        if ($ispublished) {
            $source->set('status', revision::ARCHIVED);
            $source->update();
            $revision->set('status', revision::PUBLISHED);
            $revision->update();
            $page->set('publishedrevid', $revision->get('id'));
        }
        if ((int) $page->get('draftrevid') === (int) $source->get('id')) {
            $page->set('draftrevid', $revision->get('id'));
        }
        $page->update();
        $transaction->allow_commit();
        if ($ispublished) {
            \cache_helper::purge_by_event('local_ltqbuilder_pages_changed');
        }
        self::trigger_revision_created($page, $revision);
        return $revision;
    }

    /**
     * Compare two revisions on block level (US-E13-007 AK2). The output follows in the editor.
     *
     * @param revision $from Older revision.
     * @param revision $to Newer revision.
     * @return array Keys added, removed, changed (entries with id, type, section, position, fields) and
     *     unchanged (count).
     */
    public static function diff(revision $from, revision $to): array {
        $index = function (\stdClass $doc): array {
            $blocks = [];
            foreach (document::blocks($doc) as $position => $entry) {
                $blocks[$entry['block']->id] = [
                    'block' => $entry['block'],
                    'section' => $entry['section'] + 1,
                    'position' => $position + 1,
                    'column' => $entry['column'],
                    'sectionid' => $entry['sectionobj']->id,
                ];
            }
            return $blocks;
        };
        $a = $index(self::load_document($from));
        $b = $index(self::load_document($to));
        $result = ['added' => [], 'removed' => [], 'changed' => [], 'unchanged' => 0];
        foreach ($b as $id => $entry) {
            $summary = ['id' => $id, 'type' => $entry['block']->type, 'section' => $entry['section'],
                'position' => $entry['position']];
            if (!isset($a[$id])) {
                $result['added'][] = $summary + ['fields' => []];
                continue;
            }
            $fields = self::changed_fields($a[$id]['block'], $entry['block']);
            if (
                $a[$id]['sectionid'] !== $entry['sectionid'] || $a[$id]['column'] !== $entry['column']
                    || $a[$id]['position'] !== $entry['position']
            ) {
                $fields[] = 'position';
            }
            if ($fields) {
                $result['changed'][] = $summary + ['fields' => $fields];
            } else {
                $result['unchanged']++;
            }
        }
        foreach ($a as $id => $entry) {
            if (!isset($b[$id])) {
                $result['removed'][] = ['id' => $id, 'type' => $entry['block']->type, 'section' => $entry['section'],
                    'position' => $entry['position'], 'fields' => []];
            }
        }
        return $result;
    }

    /**
     * Names of the top level properties and attributes that differ between two versions of a block.
     *
     * @param \stdClass $old Old block.
     * @param \stdClass $new New block.
     * @return string[]
     */
    private static function changed_fields(\stdClass $old, \stdClass $new): array {
        $fields = [];
        foreach (['type', 'version', 'lang', 'visibility'] as $attribute) {
            if (json_encode($old->{$attribute} ?? null) !== json_encode($new->{$attribute} ?? null)) {
                $fields[] = $attribute;
            }
        }
        $oldprops = get_object_vars($old->props ?? new \stdClass());
        $newprops = get_object_vars($new->props ?? new \stdClass());
        foreach (array_unique(array_merge(array_keys($oldprops), array_keys($newprops))) as $name) {
            if (json_encode($oldprops[$name] ?? null) !== json_encode($newprops[$name] ?? null)) {
                $fields[] = 'props.' . $name;
            }
        }
        return $fields;
    }

    /**
     * Remove old revisions (US-E13-007 AK4): the newest KEEP_REVISIONS stay, the published and the latest revision
     * stay, and revisions that were published during the last KEEP_PUBLISHED_DAYS days stay. The time of a
     * revision's last status change (publication or archiving) counts; reading a page never changes it. Revisions
     * that the removal of the installed starter site restores stay as well. Copies of media that no remaining revision
     * references are removed as well.
     *
     * @param page $page Page.
     * @param int|null $now Current time.
     * @return int Number of deleted revisions.
     */
    public static function apply_retention(page $page, ?int $now = null): int {
        $now = $now ?? time();
        return self::critical($page, fn(): int => self::apply_retention_locked($page, $now));
    }

    /**
     * Retention inside the critical section of the page.
     *
     * @param page $page Page.
     * @param int $now Current time.
     * @return int Number of deleted revisions.
     */
    private static function apply_retention_locked(page $page, int $now): int {
        global $DB;
        $limit = $now - self::KEEP_PUBLISHED_DAYS * DAYSECS;
        $keep = array_filter([(int) $page->get('publishedrevid'), (int) $page->get('draftrevid')]);
        $keep = array_merge($keep, installer::kept_revisions((int) $page->get('id')));
        $records = $DB->get_records(revision::TABLE, ['pageid' => $page->get('id')], 'id DESC', 'id, status, timemodified');
        $delete = [];
        $position = 0;
        foreach ($records as $record) {
            $position++;
            if ($position <= self::KEEP_REVISIONS || in_array((int) $record->id, $keep, true)) {
                continue;
            }
            $waspublished = in_array($record->status, [revision::PUBLISHED, revision::ARCHIVED], true);
            if ($waspublished && (int) $record->timemodified >= $limit) {
                continue;
            }
            $delete[] = (int) $record->id;
        }
        if ($delete) {
            [$insql, $params] = $DB->get_in_or_equal($delete, SQL_PARAMS_NAMED);
            $DB->set_field_select(revision::TABLE, 'restoredfrom', null, "restoredfrom {$insql}", $params);
            $DB->delete_records_select(revision::TABLE, "id {$insql}", $params);
        }
        $docs = [];
        foreach ($DB->get_records(revision::TABLE, ['pageid' => $page->get('id')], 'id', 'id, document') as $record) {
            try {
                $docs[] = document::decode($record->document);
            } catch (\moodle_exception $e) {
                // Keep all copies if a document cannot be read.
                return count($delete);
            }
        }
        (new media($page->get_context(), (int) $page->get('id')))->delete_unreferenced($docs);
        return count($delete);
    }

    /**
     * Active lock of a page, or null.
     *
     * @param page $page Page.
     * @param int|null $now Current time.
     * @return lock|null
     */
    public static function get_lock(page $page, ?int $now = null): ?lock {
        $lock = lock::get_record(['pageid' => $page->get('id')]);
        return $lock && $lock->is_active($now) ? $lock : null;
    }

    /**
     * Acquire or extend the edit lock.
     *
     * @param page $page Page.
     * @param int $userid Person.
     * @param int|null $now Current time.
     * @param bool $takeover Take over an active lock of another person. Callers check the right to do so
     *     (local/ltqbuilder:managepages); unsaved changes of the other person are not saved.
     * @return lock
     * @throws \moodle_exception locked if another person holds an active lock and $takeover is false.
     */
    public static function acquire_lock(page $page, int $userid, ?int $now = null, bool $takeover = false): lock {
        $now = $now ?? time();
        return self::critical($page, fn(): lock => self::acquire_lock_locked($page, $userid, $now, $takeover));
    }

    /**
     * Acquire or extend the edit lock inside the critical section of the page.
     *
     * @param page $page Page.
     * @param int $userid Person.
     * @param int $now Current time.
     * @param bool $takeover Take over an active lock of another person.
     * @return lock
     * @throws \moodle_exception locked if another person holds an active lock.
     */
    private static function acquire_lock_locked(page $page, int $userid, int $now, bool $takeover = false): lock {
        $lock = lock::get_record(['pageid' => $page->get('id')]);
        if (!$takeover && $lock && $lock->is_active($now) && (int) $lock->get('userid') !== $userid) {
            throw self::locked_exception($lock);
        }
        if (!$lock) {
            $lock = new lock(0, (object) ['pageid' => $page->get('id'), 'userid' => $userid,
                'timeacquired' => $now, 'timeexpires' => $now + self::LOCK_DURATION]);
            try {
                return $lock->create();
            } catch (\dml_write_exception $e) {
                // A parallel request created the lock first.
                $lock = lock::get_record(['pageid' => $page->get('id')]);
                if (!$lock || (!$takeover && (int) $lock->get('userid') !== $userid && $lock->is_active($now))) {
                    throw $lock ? self::locked_exception($lock) : $e;
                }
            }
        }
        if ((int) $lock->get('userid') !== $userid || !$lock->is_active($now)) {
            $lock->set('userid', $userid);
            $lock->set('timeacquired', $now);
        }
        $lock->set('timeexpires', $now + self::LOCK_DURATION);
        $lock->update();
        return $lock;
    }

    /**
     * Release the lock of a person.
     *
     * @param page $page Page.
     * @param int $userid Person.
     * @return bool True if a lock was released.
     */
    public static function release_lock(page $page, int $userid): bool {
        return self::critical($page, function () use ($page, $userid): bool {
            $lock = lock::get_record(['pageid' => $page->get('id'), 'userid' => $userid]);
            if (!$lock) {
                return false;
            }
            $lock->delete();
            return true;
        });
    }

    /**
     * Delete expired locks.
     *
     * @param int|null $now Current time.
     * @return int Number of deleted locks.
     */
    public static function delete_expired_locks(?int $now = null): int {
        global $DB;
        $now = $now ?? time();
        $count = $DB->count_records_select(lock::TABLE, 'timeexpires <= :now', ['now' => $now]);
        $DB->delete_records_select(lock::TABLE, 'timeexpires <= :now', ['now' => $now]);
        return $count;
    }

    /**
     * Exception for a page that another person locked, naming that person (US-E13-008 AK3).
     *
     * @param lock $lock Active lock.
     * @return \moodle_exception
     */
    public static function locked_exception(lock $lock): \moodle_exception {
        $user = \core_user::get_user((int) $lock->get('userid'));
        return new \moodle_exception('locked', 'local_ltqbuilder', '', (object) [
            'name' => $user ? fullname($user) : '?',
            'time' => userdate((int) $lock->get('timeacquired'), get_string('strftimetime', 'langconfig')),
        ]);
    }

    /**
     * Insert a revision.
     *
     * @param page $page Page.
     * @param \stdClass $doc Prepared document.
     * @param int $userid Author, 0 for system revisions.
     * @param int|null $restoredfrom Source revision.
     * @return revision
     */
    private static function add_revision(page $page, \stdClass $doc, int $userid, ?int $restoredfrom): revision {
        $result = checker::run($page, $doc);
        $revision = new revision(0, (object) [
            'pageid' => $page->get('id'),
            'schemaversion' => (string) $doc->schemaVersion,
            'document' => document::encode($doc),
            'status' => revision::DRAFT,
            'checkresult' => json_encode($result->to_array()),
            'checksum' => document::checksum($doc),
            'userid' => $userid,
            'restoredfrom' => $restoredfrom,
        ]);
        return $revision->create();
    }

    /**
     * Trigger the event for a new revision.
     *
     * @param page $page Page.
     * @param revision $revision Revision.
     * @return void
     */
    private static function trigger_revision_created(page $page, revision $revision): void {
        revision_created::create([
            'context' => $page->get_context(),
            'objectid' => $revision->get('id'),
            'other' => [
                'pageuuid' => $page->get('uuid'),
                'revisionid' => (int) $revision->get('id'),
                'schemaversion' => (string) $revision->get('schemaversion'),
            ],
        ])->trigger();
    }
}
