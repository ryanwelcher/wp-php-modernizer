# Follow WordPress Coding Standards by default

## Why

The tool is for WordPress plugin authors, and most of them follow the WordPress Coding Standards (WPCS). A suggestion that breaks WPCS is bad advice for them: it fails their `phpcs` run. Today the tool suggests short array syntax everywhere, which WPCS forbids, so the report fills up with changes they can't make (312 of 564 suggestions in the WordPress Importer scan).

## Goals

- By default, never suggest a change that conflicts with WPCS.
- A `--ignore-wpcs` flag brings those suggestions back, for plugins that don't follow WPCS.
- Text output, summary counts, HTML report and the GitHub Action comment all agree, because the rules are never run.

## Non-goals

- Reformatting Rector's "after" code to WordPress spacing (`str_contains( $a, 'b' )`). Deferred to a later change.
- A checkbox in the HTML report for WPCS conflicts (approach B).
- A GitHub Action input for the flag.
- Reading a plugin's own `phpcs.xml` to decide.

## Rules that conflict with WPCS

Checked against the PHP coding standards handbook, last modified October 14, 2026:

| Rector rule | PHP | Handbook |
|---|---|---|
| `LongArrayToShortArrayRector` | 5.4 | "Arrays must be declared using long array syntax." |
| `TernaryToElvisRector` | 5.3 | "The short ternary operator must not be used." |
| `NewMethodCallWithoutParenthesesRector` | 8.4 | Parentheses "must always be used, even when not strictly necessary." |

## Approaches

- **A. Skip the rules in Rector by default, `--ignore-wpcs` to include them.** Chosen. One switch, every output agrees, and the scan does less work.
- B. Always find them and hide them in the HTML report by default. Rejected: the text output and the Action would need a second setting for the same thing.
- C. Both. Rejected: the most to build for no need we have today.

## Design

- One list of the three rule classes above, kept in one place in `src/`, with the handbook quote for each as a comment.
- `bin/wp-php-modernizer` accepts `--ignore-wpcs` and adds it to the usage line. The CLI passes it to `Analyzer::analyze()`, which passes it to `RectorRunner::run()`.
- `RectorRunner` passes the rules to skip to the Rector config through an environment variable, the same way it passes the sets today. Empty with `--ignore-wpcs`.
- `config/shared.php` adds those rule classes to `$config->skip()`.
- README: the example output and its summary change to match (no `[5.4] Use short array syntax` lines). A short section explains the default, lists the three rules, and documents `--ignore-wpcs`.

## Left to the builder

- Where the list lives and what the environment variable is called.
- Test changes: the sample plugin fixture's `array()` calls stop producing suggestions by default; add a test that `--ignore-wpcs` brings them back.
