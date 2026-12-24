# Entwurf: Meldung an den Moodle Tracker zu `editor_tiny` (OP-7.Z19)

Noch nicht eingereicht. Vor dem Absenden auf einer unveränderten Moodle-Instanz mit dem Theme Boost nachstellen und die genaue Version eintragen. Befund im Projekt: QA-TH0.4.0-004, [QA-Bericht `theme_ltq` 0.4.0](berichte/theme_ltq-0.4.0-qa-bericht.md), Abschnitt 4.

## Text der Meldung (Englisch)

**Title:** TinyMCE editor: three accessibility violations reported by axe on pages with an editor

**Component:** Text editor TinyMCE (`editor_tiny`)

**Affects version:** to be entered after reproduction

**Steps to reproduce:**

1. Use an unmodified Moodle site with the Boost theme and the TinyMCE editor.
2. Open a page with an editor, for example the settings page of a course.
3. Run axe (WCAG 2.2 A and AA) on the page.

**Actual result:**

- The resize handle of the status bar has no `aria-valuenow` (rule `aria-required-attr`).
- The word count button has no accessible name (rule `button-name`).
- The iframe of the editor has no `title` (rule `frame-title`).

**Expected result:** no violations; each control has the attributes and the name its role requires.

## Offen in diesem Projekt

Die zweite Hälfte von OP-7.Z19, die Ausnahme in den axe-Szenarien der Suite, ist nicht umgesetzt: Sie zeigt sich erst in einem Behat-Lauf, der hier nicht möglich ist.
