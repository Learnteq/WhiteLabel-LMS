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

namespace local_ltqtemplates\local\starter;

/**
 * Content of the five starter templates in English and German (US-E05-002 AK3).
 *
 * Every starter template follows the same didactic pattern: learning goals at the start of each section, formative
 * checks (self-tests, polls, peer feedback) before graded work, and a feedback activity at the end. Texts use plain
 * language, lists instead of layout tables and no headings inside summaries, so that the heading order of the course
 * page stays intact. Images are not part of the texts; the course image is decorative.
 *
 * Each activity is a list [type, name, intro, completion, extra]. Type is a module of the core (page, forum, assign,
 * quiz, choice, feedback). Completion is view, submit, pass or manual. Extra holds the page content, the options of
 * a poll or the pass mark of a test.
 *
 * @package    local_ltqtemplates
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class definitions {
    /** @var string[] Keys of the starter templates in the order of the library. */
    public const KEYS = ['seminar', 'selfpaced', 'compliance', 'schoolsubject', 'blended'];

    /**
     * Definitions in a language.
     *
     * @param string $lang Language code; German for all codes starting with de, English otherwise.
     * @return array Key to definition with name, description, summary and sections.
     */
    public static function get(string $lang): array {
        return str_starts_with($lang, 'de') ? self::german() : self::english();
    }

    /** @var string[] Module types of activities that the starter templates create without questions. */
    public const EMPTY_TYPES = ['quiz', 'feedback'];

    /**
     * Note at the end of the description of every starter template: the tests and feedback activities have no
     * questions yet and are hidden from learners until the teaching staff adds the questions (QA-T0.1.0-003). The
     * description is shown to persons who create courses, not to learners.
     *
     * @param string $lang Language code; German for all codes starting with de, English otherwise.
     * @return string
     */
    public static function empty_activities_note(string $lang): string {
        return str_starts_with($lang, 'de')
            ? 'Tests und Feedbacks enthalten noch keine Fragen und sind für Lernende verborgen. Ergänzen Sie die Fragen '
                . 'und schalten Sie die Aktivitäten danach sichtbar.'
            : 'Quizzes and feedback activities have no questions yet and are hidden from learners. Add the questions and '
                . 'then make the activities visible.';
    }

    /**
     * Paragraphs as HTML.
     *
     * @param string ...$paragraphs Paragraphs; a paragraph starting with "- " is a list item.
     * @return string
     */
    private static function html(string ...$paragraphs): string {
        $html = '';
        $items = [];
        foreach ($paragraphs as $paragraph) {
            if (str_starts_with($paragraph, '- ')) {
                $items[] = '<li>' . s(substr($paragraph, 2)) . '</li>';
                continue;
            }
            if ($items) {
                $html .= '<ul>' . implode('', $items) . '</ul>';
                $items = [];
            }
            $html .= '<p>' . s($paragraph) . '</p>';
        }
        if ($items) {
            $html .= '<ul>' . implode('', $items) . '</ul>';
        }
        return $html;
    }

    /**
     * English definitions.
     *
     * @return array
     */
    private static function english(): array {
        $h = [self::class, 'html'];
        return [
            'seminar' => [
                'name' => 'Seminar with term paper',
                'description' => 'Eight sections and twelve activities from finding a topic to the term paper. Learning goals '
                    . 'open every section, a self-test on citing and peer feedback on the outline come before the graded '
                    . 'work, an evaluation closes the seminar.',
                'summary' => $h('In this seminar you work on a topic of your own, present it and write a term paper.'),
                'sections' => [
                    ['', '', [
                        ['page', 'Seminar plan and learning goals', $h('Dates, tasks and goals of the seminar.'), 'view',
                            $h(
                                'After the seminar you can:',
                                '- find and evaluate academic sources,',
                                '- write an outline and a term paper on a question of your own,',
                                '- give and use feedback in a respectful way.',
                                'Every section starts with its goals. Self-tests and feedback help you before graded work.'
                            )],
                        ['forum', 'Questions about the seminar', $h('Ask your questions here. Others benefit from the answers.'),
                            'manual', null],
                    ]],
                    ['Getting started and choosing a topic', $h('Goal: you choose a topic and a first question.'), [
                        ['choice', 'Choice of topic', $h('Choose the topic area you want to work on.'), 'submit',
                            ['Topic area 1', 'Topic area 2', 'Topic area 3']],
                    ]],
                    ['Academic work', $h('Goal: you search for sources and cite them correctly.'), [
                        ['page', 'Guide: research and citing', $h('Steps of a literature search and rules for citing.'),
                            'view', $h(
                                'Proceed in four steps:',
                                '- define search terms,',
                                '- search catalogues and databases,',
                                '- evaluate the sources,',
                                '- note every source with all details at once.'
                            )],
                        ['quiz', 'Self-test on citing', $h('Check your knowledge. The result does not count for your grade.'),
                            'view', null],
                    ]],
                    ['Outline', $h('Goal: you describe question, method and structure of your paper.'), [
                        ['assign', 'Submit the outline', $h('Submit an outline of one to two pages.'), 'submit', null],
                    ]],
                    ['Peer feedback', $h('Goal: you give feedback on the outline of another person and use the feedback '
                        . 'you get.'), [
                        ['forum', 'Feedback on outlines', $h('Post your outline and answer the outline of another person. '
                            . 'Name one strength and one question.'), 'manual', null],
                    ]],
                    ['Presentations', $h('Goal: you present your topic in ten minutes.'), [
                        ['assign', 'Upload presentation slides', $h('Upload your slides before the presentation.'), 'submit', null],
                    ]],
                    ['Discussion', $h('Goal: you discuss the presentations and relate them to your topic.'), [
                        ['forum', 'Discussion of the presentations', $h('Comment on at least one presentation.'), 'manual', null],
                    ]],
                    ['Term paper', $h('Goal: you write the term paper on your question.'), [
                        ['assign', 'Submit the term paper', $h('Submit your term paper as a PDF file or as text.'), 'submit', null],
                        ['page', 'Assessment criteria', $h('How the term paper is assessed.'), 'view',
                            $h(
                                'The term paper is assessed with these criteria:',
                                '- question and structure,',
                                '- use of sources,',
                                '- argument and conclusion,',
                                '- language and form.'
                            )],
                    ]],
                    ['Reflection and feedback', $h('Goal: you look back at your learning and give feedback on the seminar.'), [
                        ['feedback', 'Seminar evaluation', $h('Your feedback helps to improve the seminar. It is anonymous.'),
                            'submit', null],
                    ]],
                ],
            ],
            'selfpaced' => [
                'name' => 'Self-paced course',
                'description' => 'Three modules with content and self-test each, a final test and feedback. Suited for learning '
                    . 'without fixed dates: clear goals per module, immediate feedback in the self-tests, visible progress.',
                'summary' => $h('Learn at your own pace. Every module ends with a short self-test.'),
                'sections' => [
                    ['', '', [
                        ['page', 'How this course works', $h('Goals, structure and time needed.'), 'view',
                            $h(
                                'The course has three modules and a test at the end. Plan about one hour per module.',
                                'The ticks next to the activities show your progress.'
                            )],
                        ['forum', 'Questions and help', $h('Ask your questions here.'), 'manual', null],
                    ]],
                    ['Module 1', $h('Goal: you know the basic terms of the topic.'), [
                        ['page', 'Module 1: content', $h('Content of the first module.'), 'view',
                            $h('Read the content and note the terms that are new for you.')],
                        ['quiz', 'Module 1: self-test', $h('Check what you have learned. You can repeat the test.'), 'view', null],
                    ]],
                    ['Module 2', $h('Goal: you apply the terms to examples.'), [
                        ['page', 'Module 2: content', $h('Content of the second module.'), 'view',
                            $h('Work through the examples and compare them with your own experience.')],
                        ['quiz', 'Module 2: self-test', $h('Check what you have learned. You can repeat the test.'), 'view', null],
                    ]],
                    ['Module 3', $h('Goal: you solve a task from practice.'), [
                        ['page', 'Module 3: content', $h('Content of the third module.'), 'view',
                            $h('Solve the practical task step by step.')],
                        ['quiz', 'Module 3: self-test', $h('Check what you have learned. You can repeat the test.'), 'view', null],
                    ]],
                    ['Completion', $h('Goal: you show what you have learned and give feedback.'), [
                        ['quiz', 'Final test', $h('This test covers all modules.'), 'view', null],
                        ['feedback', 'Feedback on the course', $h('Tell us what helped you and what was missing.'), 'submit', null],
                    ]],
                ],
            ],
            'compliance' => [
                'name' => 'Mandatory training',
                'description' => 'Short mandatory training with reasons, basics, practical cases and a final test with a pass '
                    . 'mark of 80 percent. Completion is clear and verifiable; a feedback activity collects open questions.',
                'summary' => $h('This training is mandatory. It takes about 30 minutes.'),
                'sections' => [
                    ['', '', [
                        ['page', 'What this training is about', $h('Why the training is mandatory and what you learn.'),
                            'view', $h('After the training you know the rules, recognise risks and know whom to contact.')],
                    ]],
                    ['Basics', $h('Goal: you know the rules that apply to your work.'), [
                        ['page', 'The rules in brief', $h('The most important rules.'), 'view',
                            $h(
                                '- Rule 1 with a short explanation.',
                                '- Rule 2 with a short explanation.',
                                '- Rule 3 with a short explanation.'
                            )],
                        ['quiz', 'Knowledge check', $h('Check your knowledge before the practical part.'), 'view', null],
                    ]],
                    ['Practice', $h('Goal: you recognise risks in everyday situations.'), [
                        ['page', 'Practical cases', $h('Typical situations and how to act.'), 'view',
                            $h('Read each case and decide how you would act before you read the solution.')],
                    ]],
                    ['Proof of completion', $h('Goal: you prove your knowledge with at least 80 percent.'), [
                        ['quiz', 'Final test', $h('You pass with at least 80 percent. You can repeat the test.'), 'pass', 80],
                        ['feedback', 'Questions and feedback', $h('Questions that remained open and your feedback.'), 'submit',
                            null],
                    ]],
                ],
            ],
            'schoolsubject' => [
                'name' => 'School subject',
                'description' => 'Course for a school subject with three teaching units, homework, an exercise test, a project and '
                    . 'a self-assessment at the end. Every unit names its goals; exercises give feedback before graded work.',
                'summary' => $h('Materials, homework and exercises for the subject.'),
                'sections' => [
                    ['', '', [
                        ['page', 'Plan of the school year', $h('Units, dates and goals.'), 'view',
                            $h('Here you find the units of the school year and what you learn in them.')],
                        ['forum', 'Questions to the teacher', $h('Ask your questions here.'), 'manual', null],
                    ]],
                    ['Unit 1', $h('Goal: you explain the basics of the first unit.'), [
                        ['page', 'Unit 1: material', $h('Material for the first unit.'), 'view',
                            $h('Work through the material and note your questions.')],
                        ['assign', 'Unit 1: homework', $h('Solve the homework and hand it in.'), 'submit', null],
                    ]],
                    ['Unit 2', $h('Goal: you practise the methods of the second unit.'), [
                        ['page', 'Unit 2: material', $h('Material for the second unit.'), 'view',
                            $h('Work through the material and the examples.')],
                        ['quiz', 'Unit 2: exercise', $h('Practise with this exercise. It does not count for your grade.'),
                            'view', null],
                    ]],
                    ['Unit 3', $h('Goal: you apply what you have learned to a new task.'), [
                        ['page', 'Unit 3: material', $h('Material for the third unit.'), 'view',
                            $h('Work through the material and solve the tasks.')],
                        ['assign', 'Unit 3: homework', $h('Solve the homework and hand it in.'), 'submit', null],
                    ]],
                    ['Project', $h('Goal: you work on a question in a small project.'), [
                        ['assign', 'Project work', $h('Hand in the result of your project.'), 'submit', null],
                    ]],
                    ['Review', $h('Goal: you assess what you can do now.'), [
                        ['choice', 'How confident are you?', $h('Choose the answer that fits best.'), 'submit',
                            ['Very confident', 'Quite confident', 'Not yet confident']],
                    ]],
                ],
            ],
            'blended' => [
                'name' => 'Blended learning',
                'description' => 'Online preparation, two meetings in person and an online transfer task. A test of prior '
                    . 'knowledge shapes the meeting, exchange in learning groups and an evaluation complete the course.',
                'summary' => $h('This course combines online phases and meetings in person.'),
                'sections' => [
                    ['', '', [
                        ['page', 'Course flow: online and in person', $h('Phases, dates and goals.'), 'view',
                            $h(
                                'The course alternates between online phases and meetings in person:',
                                '- online preparation,',
                                '- first meeting,',
                                '- online transfer phase,',
                                '- second meeting and completion.'
                            )],
                        ['forum', 'Announcements and questions', $h('Questions about dates and organisation.'), 'manual', null],
                        ['choice', 'Date of the first meeting', $h('Choose the date that suits you.'), 'submit',
                            ['Date 1', 'Date 2']],
                    ]],
                    ['Online preparation', $h('Goal: you prepare for the first meeting.'), [
                        ['page', 'Preparation material', $h('Material for the preparation.'), 'view',
                            $h('Work through the material before the first meeting.')],
                        ['quiz', 'Check your prior knowledge', $h('Your answers help to plan the meeting.'), 'view', null],
                    ]],
                    ['First meeting', $h('Goal: you discuss and practise the content together.'), [
                        ['page', 'Material for the meeting', $h('Material and tasks for the meeting.'), 'view',
                            $h('Bring your questions from the preparation.')],
                    ]],
                    ['Online transfer', $h('Goal: you transfer the content to your own practice.'), [
                        ['assign', 'Transfer task', $h('Apply the content to a case from your practice.'), 'submit', null],
                        ['forum', 'Exchange in learning groups', $h('Discuss your case from practice in your learning group.'),
                            'manual', null],
                    ]],
                    ['Second meeting and completion', $h('Goal: you present your results and look back.'), [
                        ['page', 'Material for the second meeting', $h('Material and tasks for the meeting.'), 'view',
                            $h('Bring the result of your work from the online phase.')],
                        ['feedback', 'Evaluation', $h('Your feedback on the course. It is anonymous.'), 'submit', null],
                    ]],
                ],
            ],
        ];
    }

    /**
     * German definitions.
     *
     * @return array
     */
    private static function german(): array {
        $h = [self::class, 'html'];
        return [
            'seminar' => [
                'name' => 'Seminar mit Hausarbeit',
                'description' => 'Acht Abschnitte und zwölf Aktivitäten von der Themenfindung bis zur Hausarbeit. Lernziele '
                    . 'eröffnen jeden Abschnitt, ein Selbsttest zum Zitieren und Peer-Feedback zum Exposé kommen vor der '
                    . 'bewerteten Arbeit, eine Evaluation schließt das Seminar ab.',
                'summary' => $h('In diesem Seminar bearbeiten Sie ein eigenes Thema, stellen es vor und schreiben eine '
                    . 'Hausarbeit.'),
                'sections' => [
                    ['', '', [
                        ['page', 'Seminarplan und Lernziele', $h('Termine, Aufgaben und Ziele des Seminars.'), 'view',
                            $h(
                                'Nach dem Seminar können Sie:',
                                '- wissenschaftliche Quellen finden und bewerten,',
                                '- ein Exposé und eine Hausarbeit zu einer eigenen Fragestellung schreiben,',
                                '- Feedback respektvoll geben und nutzen.',
                                'Jeder Abschnitt beginnt mit seinen Zielen. Selbsttests und Feedback helfen Ihnen vor '
                                . 'bewerteten Arbeiten.'
                            )],
                        ['forum', 'Fragen zum Seminar', $h('Stellen Sie hier Ihre Fragen. Alle profitieren von den Antworten.'),
                            'manual', null],
                    ]],
                    ['Einstieg und Themenfindung', $h('Ziel: Sie wählen ein Thema und eine erste Fragestellung.'), [
                        ['choice', 'Themenwahl', $h('Wählen Sie den Themenbereich, den Sie bearbeiten möchten.'), 'submit',
                            ['Themenbereich 1', 'Themenbereich 2', 'Themenbereich 3']],
                    ]],
                    ['Wissenschaftliches Arbeiten', $h('Ziel: Sie recherchieren Quellen und zitieren sie korrekt.'), [
                        ['page', 'Leitfaden Recherche und Zitieren',
                            $h('Schritte einer Literaturrecherche und Regeln zum Zitieren.'),
                            'view', $h(
                                'Gehen Sie in vier Schritten vor:',
                                '- Suchbegriffe festlegen,',
                                '- Kataloge und Datenbanken durchsuchen,',
                                '- Quellen bewerten,',
                                '- jede Quelle sofort mit allen Angaben notieren.'
                            )],
                        ['quiz', 'Selbsttest Zitieren', $h('Prüfen Sie Ihr Wissen. Das Ergebnis zählt nicht für die Note.'),
                            'view', null],
                    ]],
                    ['Exposé', $h('Ziel: Sie beschreiben Fragestellung, Methode und Gliederung Ihrer Arbeit.'), [
                        ['assign', 'Exposé einreichen', $h('Reichen Sie ein Exposé von ein bis zwei Seiten ein.'), 'submit', null],
                    ]],
                    ['Peer-Feedback', $h('Ziel: Sie geben Feedback zum Exposé einer anderen Person und nutzen das Feedback, das '
                        . 'Sie erhalten.'), [
                        ['forum', 'Feedback zu den Exposés', $h('Stellen Sie Ihr Exposé ein und antworten Sie auf das Exposé '
                            . 'einer anderen Person. Nennen Sie eine Stärke und eine Frage.'), 'manual', null],
                    ]],
                    ['Referate', $h('Ziel: Sie stellen Ihr Thema in zehn Minuten vor.'), [
                        ['assign', 'Referatsfolien hochladen', $h('Laden Sie Ihre Folien vor dem Referat hoch.'), 'submit', null],
                    ]],
                    ['Diskussion', $h('Ziel: Sie diskutieren die Referate und beziehen sie auf Ihr Thema.'), [
                        ['forum', 'Diskussion der Referate', $h('Kommentieren Sie mindestens ein Referat.'), 'manual', null],
                    ]],
                    ['Hausarbeit', $h('Ziel: Sie schreiben die Hausarbeit zu Ihrer Fragestellung.'), [
                        ['assign', 'Hausarbeit einreichen', $h('Reichen Sie Ihre Hausarbeit als PDF-Datei oder als Text ein.'),
                            'submit', null],
                        ['page', 'Bewertungskriterien', $h('So wird die Hausarbeit bewertet.'), 'view',
                            $h(
                                'Die Hausarbeit wird nach diesen Kriterien bewertet:',
                                '- Fragestellung und Gliederung,',
                                '- Umgang mit Quellen,',
                                '- Argumentation und Fazit,',
                                '- Sprache und Form.'
                            )],
                    ]],
                    ['Reflexion und Feedback', $h('Ziel: Sie blicken auf Ihr Lernen zurück und geben Feedback zum Seminar.'), [
                        ['feedback', 'Seminarevaluation', $h('Ihr Feedback hilft, das Seminar zu verbessern. Es ist anonym.'),
                            'submit', null],
                    ]],
                ],
            ],
            'selfpaced' => [
                'name' => 'Selbstlernkurs',
                'description' => 'Drei Module mit Inhalt und Selbsttest, ein Abschlusstest und Feedback. Geeignet für Lernen ohne '
                    . 'feste Termine: klare Ziele je Modul, sofortige Rückmeldung in den Selbsttests, sichtbarer Fortschritt.',
                'summary' => $h('Lernen Sie in Ihrem eigenen Tempo. Jedes Modul endet mit einem kurzen Selbsttest.'),
                'sections' => [
                    ['', '', [
                        ['page', 'So funktioniert dieser Kurs', $h('Ziele, Aufbau und Zeitbedarf.'), 'view',
                            $h(
                                'Der Kurs hat drei Module und am Ende einen Test. Planen Sie etwa eine Stunde je Modul ein.',
                                'Die Häkchen neben den Aktivitäten zeigen Ihren Fortschritt.'
                            )],
                        ['forum', 'Fragen und Hilfe', $h('Stellen Sie hier Ihre Fragen.'), 'manual', null],
                    ]],
                    ['Modul 1', $h('Ziel: Sie kennen die Grundbegriffe des Themas.'), [
                        ['page', 'Modul 1: Inhalt', $h('Inhalt des ersten Moduls.'), 'view',
                            $h('Lesen Sie den Inhalt und notieren Sie die Begriffe, die für Sie neu sind.')],
                        ['quiz', 'Modul 1: Selbsttest', $h('Prüfen Sie, was Sie gelernt haben. Sie können den Test wiederholen.'),
                            'view', null],
                    ]],
                    ['Modul 2', $h('Ziel: Sie wenden die Begriffe auf Beispiele an.'), [
                        ['page', 'Modul 2: Inhalt', $h('Inhalt des zweiten Moduls.'), 'view',
                            $h('Bearbeiten Sie die Beispiele und vergleichen Sie sie mit Ihrer eigenen Erfahrung.')],
                        ['quiz', 'Modul 2: Selbsttest', $h('Prüfen Sie, was Sie gelernt haben. Sie können den Test wiederholen.'),
                            'view', null],
                    ]],
                    ['Modul 3', $h('Ziel: Sie lösen eine Aufgabe aus der Praxis.'), [
                        ['page', 'Modul 3: Inhalt', $h('Inhalt des dritten Moduls.'), 'view',
                            $h('Lösen Sie die Praxisaufgabe Schritt für Schritt.')],
                        ['quiz', 'Modul 3: Selbsttest', $h('Prüfen Sie, was Sie gelernt haben. Sie können den Test wiederholen.'),
                            'view', null],
                    ]],
                    ['Abschluss', $h('Ziel: Sie zeigen, was Sie gelernt haben, und geben Feedback.'), [
                        ['quiz', 'Abschlusstest', $h('Dieser Test umfasst alle Module.'), 'view', null],
                        ['feedback', 'Rückmeldung zum Kurs', $h('Sagen Sie uns, was Ihnen geholfen hat und was gefehlt hat.'),
                            'submit', null],
                    ]],
                ],
            ],
            'compliance' => [
                'name' => 'Pflichtschulung',
                'description' => 'Kurze Pflichtschulung mit Begründung, Grundlagen, Praxisfällen und Abschlusstest mit '
                    . 'Bestehensgrenze 80 Prozent. Der Abschluss ist eindeutig und nachweisbar; eine Feedback-Aktivität sammelt '
                    . 'offene Fragen.',
                'summary' => $h('Diese Schulung ist verpflichtend. Sie dauert etwa 30 Minuten.'),
                'sections' => [
                    ['', '', [
                        ['page', 'Worum es in dieser Schulung geht', $h('Warum die Schulung Pflicht ist und was Sie lernen.'),
                            'view', $h('Nach der Schulung kennen Sie die Regeln, erkennen Risiken und wissen, an wen Sie sich '
                                . 'wenden.')],
                    ]],
                    ['Grundlagen', $h('Ziel: Sie kennen die Regeln, die für Ihre Arbeit gelten.'), [
                        ['page', 'Die Regeln im Überblick', $h('Die wichtigsten Regeln.'), 'view',
                            $h(
                                '- Regel 1 mit kurzer Erklärung.',
                                '- Regel 2 mit kurzer Erklärung.',
                                '- Regel 3 mit kurzer Erklärung.'
                            )],
                        ['quiz', 'Wissenscheck', $h('Prüfen Sie Ihr Wissen vor dem Praxisteil.'), 'view', null],
                    ]],
                    ['Praxis', $h('Ziel: Sie erkennen Risiken in alltäglichen Situationen.'), [
                        ['page', 'Fälle aus der Praxis', $h('Typische Situationen und wie Sie handeln.'), 'view',
                            $h('Lesen Sie jeden Fall und entscheiden Sie, wie Sie handeln würden, bevor Sie die Lösung lesen.')],
                    ]],
                    ['Nachweis', $h('Ziel: Sie weisen Ihr Wissen mit mindestens 80 Prozent nach.'), [
                        ['quiz', 'Abschlusstest', $h('Sie bestehen mit mindestens 80 Prozent. Sie können den Test wiederholen.'),
                            'pass', 80],
                        ['feedback', 'Fragen und Feedback', $h('Offen gebliebene Fragen und Ihr Feedback.'), 'submit', null],
                    ]],
                ],
            ],
            'schoolsubject' => [
                'name' => 'Schulfach',
                'description' => 'Kurs für ein Schulfach mit drei Unterrichtseinheiten, Hausaufgaben, einer Übung, einem Projekt '
                    . 'und einer Selbsteinschätzung zum Schluss. Jede Einheit nennt ihre Ziele; Übungen geben Rückmeldung vor '
                    . 'bewerteten Aufgaben.',
                'summary' => $h('Material, Hausaufgaben und Übungen für das Fach.'),
                'sections' => [
                    ['', '', [
                        ['page', 'Fahrplan des Schuljahres', $h('Einheiten, Termine und Ziele.'), 'view',
                            $h('Hier findest du die Einheiten des Schuljahres und was du in ihnen lernst.')],
                        ['forum', 'Fragen an die Lehrkraft', $h('Stelle hier deine Fragen.'), 'manual', null],
                    ]],
                    ['Einheit 1', $h('Ziel: Du erklärst die Grundlagen der ersten Einheit.'), [
                        ['page', 'Einheit 1: Material', $h('Material für die erste Einheit.'), 'view',
                            $h('Bearbeite das Material und notiere deine Fragen.')],
                        ['assign', 'Einheit 1: Hausaufgabe', $h('Löse die Hausaufgabe und gib sie ab.'), 'submit', null],
                    ]],
                    ['Einheit 2', $h('Ziel: Du übst die Methoden der zweiten Einheit.'), [
                        ['page', 'Einheit 2: Material', $h('Material für die zweite Einheit.'), 'view',
                            $h('Bearbeite das Material und die Beispiele.')],
                        ['quiz', 'Einheit 2: Übung', $h('Übe mit dieser Übung. Sie zählt nicht für die Note.'), 'view', null],
                    ]],
                    ['Einheit 3', $h('Ziel: Du wendest das Gelernte auf eine neue Aufgabe an.'), [
                        ['page', 'Einheit 3: Material', $h('Material für die dritte Einheit.'), 'view',
                            $h('Bearbeite das Material und löse die Aufgaben.')],
                        ['assign', 'Einheit 3: Hausaufgabe', $h('Löse die Hausaufgabe und gib sie ab.'), 'submit', null],
                    ]],
                    ['Projekt', $h('Ziel: Du bearbeitest eine Fragestellung in einem kleinen Projekt.'), [
                        ['assign', 'Projektarbeit', $h('Gib das Ergebnis deines Projekts ab.'), 'submit', null],
                    ]],
                    ['Rückblick', $h('Ziel: Du schätzt ein, was du jetzt kannst.'), [
                        ['choice', 'Wie sicher fühlst du dich?', $h('Wähle die Antwort, die am besten passt.'), 'submit',
                            ['Sehr sicher', 'Ziemlich sicher', 'Noch nicht sicher']],
                    ]],
                ],
            ],
            'blended' => [
                'name' => 'Blended Learning',
                'description' => 'Online-Vorbereitung, zwei Präsenztreffen und eine Online-Transferaufgabe. Ein Test des '
                    . 'Vorwissens prägt das Treffen, Austausch in Lerngruppen und eine Evaluation runden den Kurs ab.',
                'summary' => $h('Dieser Kurs verbindet Online-Phasen und Präsenztreffen.'),
                'sections' => [
                    ['', '', [
                        ['page', 'Ablauf: online und in Präsenz', $h('Phasen, Termine und Ziele.'), 'view',
                            $h(
                                'Der Kurs wechselt zwischen Online-Phasen und Präsenztreffen:',
                                '- Online-Vorbereitung,',
                                '- erstes Treffen,',
                                '- Online-Transferphase,',
                                '- zweites Treffen und Abschluss.'
                            )],
                        ['forum', 'Ankündigungen und Fragen', $h('Fragen zu Terminen und Organisation.'), 'manual', null],
                        ['choice', 'Termin des ersten Treffens', $h('Wählen Sie den Termin, der Ihnen passt.'), 'submit',
                            ['Termin 1', 'Termin 2']],
                    ]],
                    ['Online-Vorbereitung', $h('Ziel: Sie bereiten sich auf das erste Treffen vor.'), [
                        ['page', 'Material zur Vorbereitung', $h('Material für die Vorbereitung.'), 'view',
                            $h('Bearbeiten Sie das Material vor dem ersten Treffen.')],
                        ['quiz', 'Vorwissen prüfen', $h('Ihre Antworten helfen, das Treffen zu planen.'), 'view', null],
                    ]],
                    ['Erstes Treffen', $h('Ziel: Sie besprechen und üben die Inhalte gemeinsam.'), [
                        ['page', 'Material für das Treffen', $h('Material und Aufgaben für das Treffen.'), 'view',
                            $h('Bringen Sie Ihre Fragen aus der Vorbereitung mit.')],
                    ]],
                    ['Online-Transfer', $h('Ziel: Sie übertragen die Inhalte auf Ihre eigene Praxis.'), [
                        ['assign', 'Transferaufgabe', $h('Wenden Sie die Inhalte auf einen Fall aus Ihrer Praxis an.'), 'submit',
                            null],
                        ['forum', 'Austausch in Lerngruppen', $h('Besprechen Sie Ihren Praxisfall in Ihrer Lerngruppe.'),
                            'manual', null],
                    ]],
                    ['Zweites Treffen und Abschluss', $h('Ziel: Sie stellen Ihre Ergebnisse vor und blicken zurück.'), [
                        ['page', 'Material für das zweite Treffen', $h('Material und Aufgaben für das Treffen.'), 'view',
                            $h('Bringen Sie das Ergebnis Ihrer Arbeit aus der Online-Phase mit.')],
                        ['feedback', 'Evaluation', $h('Ihr Feedback zum Kurs. Es ist anonym.'), 'submit', null],
                    ]],
                ],
            ],
        ];
    }
}
