# Cloze (fill in the blank) lesson page type

A Moodle **lesson page type** subplugin (`lessonpagetype_cloze`) that adds
fill-in-the-blank ("cloze") question pages to the Lesson activity.

Teachers author a page whose contents embed gaps using Moodle's standard
[Cloze / embedded-answers syntax](https://docs.moodle.org/en/Embedded_Answers_(Cloze)_question_type).
Students answer inline, and the page grades itself and routes to the next
page (correct) or stays on the page (wrong).

## Features

- Reuses the core Cloze parser (`qtype_multianswer_extract_question()`) so any
  syntax valid in the Cloze question type is valid here.
- Supports three gap subtypes:
  - `SHORTANSWER` / `SA` — free text input.
  - `NUMERICAL` / `NM` — numeric input with tolerance; accepts `,` or `.` as
    the decimal separator.
  - `MULTICHOICE` / `MC` — a dropdown of shuffled options.
- Inline rendering: gaps flow inside the sentence rather than as a stacked form.
- Grading model uses the lesson's own scoring (no question engine):
  - All gaps correct → routes to the *correct* row (default: next page).
  - Any gap wrong → routes to the *wrong* row (default: this page).
  - Under custom scoring, `earned_score()` gives partial credit as the weighted
    sum of per-gap fractions.
- Stores no personal data of its own (attempts are held by the lesson module).

## Requirements

- Moodle 5.x (`$plugin->requires = 2025092600`).
- The `mod_lesson` activity and the `qtype_multianswer` question type (both core).

## Installation

Copy the plugin into the lesson pagetypes directory so the component resolves to
`lessonpagetype_cloze`:

```
mod/lesson/pagetypes/cloze/
```

Then visit **Site administration → Notifications** to complete installation.

## Authoring

Add a **Cloze (fill in the blank)** question page to a lesson. Write the page
contents and embed gaps with `{weight:TYPE:=answer~answer}`:

```
The {1:SHORTANSWER:=cat} sat on the {1:NUMERICAL:=4:0} mats.
```

- `weight` — points for the gap (used for the page total and partial credit).
- `TYPE` — `SHORTANSWER` (`SA`), `NUMERICAL` (`NM`) or `MULTICHOICE` (`MC`).
- Prefix a correct answer with `=` or `%100%`; separate alternatives with `~`.
- `NUMERICAL` answers may add a tolerance after a colon, e.g. `{1:NUMERICAL:=4:0.5}`.

The page must parse into at least one gap or the form fails validation.

Each cloze page has exactly two routing rows, configured on the edit form:

| Row     | Default jump | Default score      |
|---------|--------------|--------------------|
| Correct | Next page    | sum of gap weights |
| Wrong   | This page    | 0                  |

You can set a response and a jump for each row.

## File overview

| File | Purpose |
|------|---------|
| `pagetype.php` | `lesson_page_type_cloze` (runtime/grading), plus the learner and authoring forms. |
| `classes/cloze_parser.php` | Parses Cloze syntax into segments/gaps and grades single gaps. |
| `classes/parsed_cloze.php` | Value object holding parsed segments, gaps and errors. |
| `lang/en/lessonpagetype_cloze.php` | English language strings. |
| `styles.css` | Inline layout for the gap controls. |
| `tests/` | PHPUnit (parser + pagetype) and Behat acceptance tests. |

## Testing

```bash
# PHPUnit
vendor/bin/phpunit --testsuite lessonpagetype_cloze_testsuite

# Behat
vendor/bin/behat --tags @lessonpagetype_cloze
```

## License

GNU GPL v3 or later. Copyright 2026 mebis.
