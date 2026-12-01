# wp-php-modernizer: design

Approved 2026-12-01.

**Revised 2026-12-01 after testing on advanced-query-loop:** the tool now covers every PHP-version rule set from 5.2 to 8.3. Each suggestion is labeled with the version that introduced the feature (for example `[5.4]` or `[8.0]`). A rule that repeats in one file is shown on one line with its line numbers. `build/` and `tests/` are skipped. Rules that are not tied to a PHP version, such as type declarations, are still out of scope. Later the same day it was extended to PHP 8.6, the latest release (November 2026). Suggestions that need a version above PHP 8.3, which wordpress.org recommends, are marked `(above recommended)`, and a note is printed under the summary. Where this note and the text below disagree, this note wins.

## Intent

Plugin authors point the tool at their own plugin and get a list of places where newer PHP features would improve the code. Every suggestion carries the PHP version it needs, so authors can see what they can adopt at the versions WordPress supports. The tool reports only and never changes files.

## Goals

- Report modernization suggestions for a WordPress plugin, targeting PHP 8.1 and PHP 8.3.
- Label each suggestion `[8.1]` or `[8.3]` in a single report grouped by file, with a summary count per version.
- Ship two ways: a Composer-installed CLI, and a GitHub Action that runs the CLI on pull requests and posts the report as a PR comment.

## Non-goals

- Auto-fixing code.
- A hosted web service or zip-upload page (deferred).
- Custom PHPStan rules.

## Anti-goals

- Suggestions that would break a plugin, such as adding parameter types to methods that override untyped WordPress core methods (`WP_Widget`, `WP_REST_Controller`, and others).
- Modifying the analyzed plugin's files in any way.

## Constraints

- Target versions: 8.1 and 8.3. Targets should be easy to change later.
- The tool must understand WordPress core classes and functions (via `php-stubs/wordpress-stubs`).

## Approaches considered

1. **Rector in dry-run mode (chosen).** Rector's existing PHP level sets give broad, maintained coverage. Output is diffs plus applied rule names, so we format our own report.
2. **Custom PHPStan rules.** Friendlier messages but every rule is hand-written, so coverage starts small. Rejected.
3. **Hosted web page.** Requires running a server and handling private code. Deferred. The user wanted plugin authors checking their own code, which a GitHub Action serves without hosting.

## Design

- Run Rector twice against the plugin in dry-run mode with JSON output: once with the up-to-8.1 level set, once with the up-to-8.3 level set.
- Changes found in the 8.1 run are labeled `[8.1]`. Changes found only in the 8.3 run are labeled `[8.3]`.
- A small PHP script merges both runs into one text report grouped by file, with line numbers and a human-readable description per rule, followed by a summary.
- WordPress stubs are loaded so Rector can resolve core classes and respects parent signatures.
- GitHub Action: a composite action that installs the tool, runs it on the repo, and posts or updates one PR comment with the report.

Example output:

```
includes/class-settings.php
  [8.1] Line 42  Use constructor property promotion
  [8.1] Line 88  Replace switch with match
  [8.3] Line 15  Add types to class constants

Summary: 14 suggestions (11 need PHP 8.1, 3 need PHP 8.3)
```

## Left to the builder

- Exact mapping of Rector rule class names to readable descriptions (fallback to the rule's short class name).
- How line numbers are derived from Rector's diff output.
- Exit codes (suggest 0 always, since this is advisory).
- Expect fewer 8.3 suggestions: 8.2 and 8.3 added less new syntax.

## Possible extras (not in scope)

- Compare suggestions against the plugin's `Requires PHP` header.
- Zip-upload web page for authors not on GitHub.
