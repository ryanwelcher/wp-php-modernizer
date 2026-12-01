# wp-php-modernizer Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A Composer CLI and GitHub Action that reports (never applies) PHP 8.1 and 8.3 modernization suggestions for a WordPress plugin, one labeled report grouped by file.

**Architecture:** Rector runs twice in dry-run JSON mode (up-to-8.1 and up-to-8.3 level sets, WordPress stubs autoloaded). Rector's JSON gives applied rules per file, not per line, so for files with more than one rule the tool re-runs Rector on that file with `--only=<rule>` to get each rule's own diff and line numbers. A formatter prints the grouped report. The Action is a composite wrapper that runs the CLI and posts/updates one PR comment.

**Tech Stack:** PHP ^8.1, rector/rector ^2.3, php-stubs/wordpress-stubs, PHPUnit ^11, GitHub composite action, `gh` CLI.

**Spec:** `docs/superpowers/specs/2026-12-01-wp-php-modernizer-design.md`

## Global Constraints

- Targets: PHP 8.1 and PHP 8.3. Labels are exactly `[8.1]` and `[8.3]`.
- Never modify analyzed files: every Rector call uses `--dry-run`.
- Every Rector call also uses `--output-format=json --no-progress-bar --clear-cache` (cache would hide diffs on repeat runs).
- Summary line copy, exactly: `Summary: N suggestions (X need PHP 8.1, Y need PHP 8.3)`.
- Empty result copy, exactly: `No suggestions found.`
- Exit codes: `0` whenever a report is produced (advisory tool); `2` for usage errors (missing/invalid path) or Rector failing to run at all.
- Rector is invoked with `proc_open` and an argument array, never a shell string.
- Namespace `WpPhpModernizer\`, PSR-4 from `src/`.

## Review Focus

1. **Plugin ships its own `vendor/` or `node_modules/`.** Expected: those are skipped; no suggestions for third-party code. Test in Task 3.
2. **Class overriding an untyped WP core method (`WP_Widget::widget($args, $instance)`).** Expected: no suggestion that changes that signature. Test in Task 3.
3. **A file that fails to parse.** Expected: report still lists other files, plus a `Could not analyze:` line for the broken file; exit 0. Test in Task 3 (Analyzer) and Task 4 (CLI output).
4. **Plugin path is relative (`.`) or contains spaces.** Expected: works, report paths are relative to the plugin root. Test in Task 4.
5. **Plugin with no suggestions or no PHP files.** Expected: `No suggestions found.`, exit 0. Test in Task 4.

---

### Task 1: Scaffold, Suggestion value object, DiffParser

**Files:**
- Create: `composer.json`, `phpunit.xml.dist`, `.gitignore` (`/vendor/`, `.phpunit.cache`)
- Create: `src/Suggestion.php`, `src/DiffParser.php`
- Test: `tests/DiffParserTest.php`

**Interfaces:**
- Produces: `final class Suggestion { public function __construct(public readonly string $file, public readonly int $line, public readonly string $rule, public readonly string $version) }` where `$file` is relative to the plugin root, `$rule` is the fully qualified Rector class, `$version` is `'8.1'` or `'8.3'`.
- Produces: `final class DiffParser { public static function changedLines(string $diff): list<int> }` returning, per hunk, the original-file line number of the first `-` or `+` line in that hunk, ascending, de-duplicated.

- [ ] **Step 1:** Create `composer.json`: name `ryanwelcher/wp-php-modernizer`, `"bin": ["bin/wp-php-modernizer"]`, require `php ^8.1`, `rector/rector ^2.3`, `php-stubs/wordpress-stubs *`; require-dev `phpunit/phpunit ^11`; PSR-4 `WpPhpModernizer\\` → `src/`, autoload-dev `WpPhpModernizer\\Tests\\` → `tests/`. Run `composer install`. Add `phpunit.xml.dist` pointing at `tests/`.

- [ ] **Step 2: Write the failing tests** in `tests/DiffParserTest.php`:
  - `test_single_hunk_reports_first_changed_line`: diff with header `@@ -40,7 +40,5 @@` then two context lines then a `-` line → `[42]`.
  - `test_multiple_hunks`: hunks `@@ -10,3 +10,3 @@` (change on its first line) and `@@ -88,6 +88,4 @@` (one context line first) → `[10, 89]`.
  - `test_ignores_file_headers`: diff starting with `--- Original` / `+++ New` lines before the first hunk → those are not counted.
  - `test_empty_diff_returns_empty_array`: `''` → `[]`.

- [ ] **Step 3:** Run `vendor/bin/phpunit tests/DiffParserTest.php`. Expected: FAIL, class not found.

- [ ] **Step 4:** Implement `Suggestion` and `DiffParser::changedLines()`. Walk lines; on `@@ -A,...` set counter to A; context (` `) and `-` lines advance the counter; `+` lines do not; record counter at the first `-`/`+` per hunk. Skip `---`/`+++` header lines.

- [ ] **Step 5:** Run the tests. Expected: PASS.

- [ ] **Step 6: Commit** `git add -A && git commit -m "feat: scaffold package, Suggestion and DiffParser"`

---

### Task 2: RuleDescriptions and ReportFormatter

**Files:**
- Create: `src/RuleDescriptions.php`, `src/ReportFormatter.php`
- Test: `tests/RuleDescriptionsTest.php`, `tests/ReportFormatterTest.php`

**Interfaces:**
- Consumes: `Suggestion` (Task 1).
- Produces: `final class RuleDescriptions { public static function describe(string $ruleClass): string }`
- Produces: `final class ReportFormatter { public static function format(list<Suggestion> $suggestions, list<string> $unanalyzed = []): string }` (`$unanalyzed` = relative paths Rector could not parse).

- [ ] **Step 1: Write the failing tests.**
  - `RuleDescriptionsTest::test_known_rules`: `ClassPropertyAssignToConstructorPromotionRector` → `Use constructor property promotion`; `ChangeSwitchToMatchRector` → `Replace switch with match`; `StrContainsRector` → `Use str_contains()`; `AddTypeToConstRector` → `Add types to class constants`; `ReadOnlyPropertyRector` → `Make property readonly`. (Pass fully qualified class names; map keys are the short names.)
  - `RuleDescriptionsTest::test_unknown_rule_falls_back_to_humanized_short_name`: `Rector\Php81\Rector\Foo\FirstClassCallableRector` → `First class callable`.
  - `ReportFormatterTest::test_groups_by_file_sorted_by_line`: three suggestions across two files, given out of order → output exactly matches the spec example layout:
    ```
    includes/class-settings.php
      [8.1] Line 42  Use constructor property promotion
      [8.1] Line 88  Replace switch with match
      [8.3] Line 15  ...
    ```
    Files sorted alphabetically, suggestions within a file sorted by line, blank line between files, then the summary.
  - `ReportFormatterTest::test_summary_counts`: 11 × `8.1` + 3 × `8.3` → last line `Summary: 14 suggestions (11 need PHP 8.1, 3 need PHP 8.3)`.
  - `ReportFormatterTest::test_empty`: `[]` → `No suggestions found.`
  - `ReportFormatterTest::test_unanalyzed_files_listed`: one suggestion plus `['broken.php']` → output contains `Could not analyze: broken.php` after the summary.

  Line format: two-space indent, label, ` Line `, number, two spaces, description. Sort order within a file: line ascending, then label. Note: lines within a file are sorted by line number, so the spec example's `[8.3] Line 15` would actually print first; the test asserts line order.

- [ ] **Step 2:** Run `vendor/bin/phpunit`. Expected: FAIL.

- [ ] **Step 3:** Implement both classes. Fallback: short class name, strip trailing `Rector`, split CamelCase, sentence case.

- [ ] **Step 4:** Run `vendor/bin/phpunit`. Expected: PASS.

- [ ] **Step 5: Commit** `git add -A && git commit -m "feat: rule descriptions and report formatter"`

---

### Task 3: Rector configs, RectorRunner, Analyzer

**Files:**
- Create: `config/rector-81.php`, `config/rector-83.php`
- Create: `src/RectorRunner.php`, `src/Analyzer.php`, `src/AnalysisResult.php`
- Create fixture: `tests/fixtures/sample-plugin/` with:
  - `sample-plugin.php` (plugin header; `strpos($a, 'x') !== false`)
  - `includes/class-settings.php` (class with constructor assigning params to properties; a `switch` that only returns values)
  - `includes/class-constants.php` (`final class` with an untyped `const VERSION = '1.0';`)
  - `includes/class-widget.php` (class extending `WP_Widget` overriding `widget($args, $instance)` and nothing else)
  - `includes/broken.php` (syntax error)
  - `vendor/legacy/old.php` (same `strpos` pattern)
  - `node_modules/pkg/old.php` (same `strpos` pattern)
- Test: `tests/AnalyzerTest.php`

**Interfaces:**
- Produces: `final class RectorRunner { public function run(string $config, string $pluginPath, ?string $only = null, ?string $file = null): array }` returns decoded Rector JSON (`file_diffs[]` with `file`, `diff`, `applied_rectors`; optional `errors[]`). Throws `\RuntimeException` if Rector exits with no parsable JSON.
- Produces: `final class Analyzer { public function __construct(RectorRunner $runner = new RectorRunner()); public function analyze(string $pluginPath): AnalysisResult }` and `final class AnalysisResult { public function __construct(public readonly array $suggestions /* list<Suggestion> */, public readonly array $unanalyzed /* list<string> relative paths */) }` (put `AnalysisResult` in `src/AnalysisResult.php`).

- [ ] **Step 1:** Write both configs with `RectorConfig::configure()`: `withPhpSets(php81: true)` / `withPhpSets(php83: true)`; `withAutoloadPaths([<package>/vendor/php-stubs/wordpress-stubs/wordpress-stubs.php])` resolved via `Composer\InstalledVersions::getInstallPath('php-stubs/wordpress-stubs')`; paths from env `WP_PHP_MODERNIZER_TARGET`; `withSkip([$target.'/vendor', $target.'/node_modules'])`.

- [ ] **Step 2: Write the failing tests** in `tests/AnalyzerTest.php` (one `analyze()` call in `setUpBeforeClass`, shared result):
  - `test_finds_81_suggestions`: includes `[file 'includes/class-settings.php', rule ends with ClassPropertyAssignToConstructorPromotionRector, version '8.1']`, the `ChangeSwitchToMatchRector` one, and `StrContainsRector` for `sample-plugin.php`, each with a line > 0.
  - `test_finds_83_suggestion`: `AddTypeToConstRector` in `includes/class-constants.php` labeled `8.3`.
  - `test_multi_rule_file_gets_distinct_lines`: the two `class-settings.php` suggestions have different line numbers.
  - `test_skips_vendor_and_node_modules`: no suggestion file starts with `vendor/` or `node_modules/`.
  - `test_does_not_touch_wp_core_override`: no suggestion for `includes/class-widget.php`.
  - `test_reports_unparsable_file`: `unanalyzed` contains `includes/broken.php`, and other suggestions are still present.
  - `test_does_not_modify_files`: sha1 of every fixture file is unchanged after analysis.

- [ ] **Step 3:** Run `vendor/bin/phpunit tests/AnalyzerTest.php`. Expected: FAIL.

- [ ] **Step 4:** Implement `RectorRunner::run()`: binary from `InstalledVersions::getInstallPath('rector/rector').'/bin/rector'`; args `process [<file>] --config <config> --dry-run --output-format=json --no-progress-bar --clear-cache [--only=<rule>]`; env `WP_PHP_MODERNIZER_TARGET=<realpath plugin>`; read stdout fully.

- [ ] **Step 5:** Implement `Analyzer::analyze()`:
  1. Run 8.1 config and 8.3 config over the plugin.
  2. Collect `(file, rule)` pairs from both runs. Version is `8.1` if the pair is in the 8.1 run, else `8.3`. Config for follow-ups is the matching one.
  3. If a file has exactly one rule, lines come from that file's diff via `DiffParser::changedLines()`. Otherwise re-run with `--only=<rule>` on that file and parse that diff.
  4. One `Suggestion` per changed line. Paths made relative to the plugin realpath.
  5. `errors[].file` from either run → `unanalyzed` (relative, unique, sorted).

- [ ] **Step 6:** Run `vendor/bin/phpunit`. Expected: PASS. If a named rule does not fire on its fixture, adjust the fixture code (not the assertion) until the real Rector rule triggers, and note it in the commit message.

- [ ] **Step 7: Commit** `git add -A && git commit -m "feat: Rector-backed analyzer with 8.1/8.3 labeling"`

---

### Task 4: CLI

**Files:**
- Create: `bin/wp-php-modernizer` (executable, `#!/usr/bin/env php`)
- Test: `tests/CliTest.php`

**Interfaces:**
- Consumes: `Analyzer::analyze()`, `ReportFormatter::format()`.
- Produces: `wp-php-modernizer [path]` (path defaults to cwd). Report on stdout. Exit codes per Global Constraints. Errors on stderr.

- [ ] **Step 1: Write the failing tests** (run the binary with `proc_open` array args):
  - `test_reports_on_fixture`: exit 0; stdout contains `includes/class-settings.php` and a line matching `/^Summary: \d+ suggestions \(\d+ need PHP 8\.1, \d+ need PHP 8\.3\)$/m`; contains `Could not analyze: includes/broken.php`.
  - `test_relative_path_and_spaces`: copy fixture to `sys_get_temp_dir().'/wp pm test/plugin'`, run with cwd set to that dir and argument `.` → exit 0, report paths do not contain the temp dir.
  - `test_no_suggestions`: temp dir containing one already-modern PHP file → stdout `No suggestions found.`, exit 0.
  - `test_empty_dir`: temp dir with no PHP files → `No suggestions found.`, exit 0.
  - `test_missing_path`: argument `/nope/does-not-exist` → exit 2, stderr contains `Path not found`.

- [ ] **Step 2:** Run `vendor/bin/phpunit tests/CliTest.php`. Expected: FAIL.

- [ ] **Step 3:** Implement the binary: find autoloader (`__DIR__.'/../vendor/autoload.php'` or `__DIR__.'/../../../autoload.php'` when installed as a dependency), validate path, call analyzer, print, catch `RuntimeException` → stderr + exit 2.

- [ ] **Step 4:** Run `vendor/bin/phpunit`. Expected: all PASS.

- [ ] **Step 5: Commit** `git add -A && git commit -m "feat: wp-php-modernizer CLI"`

---

### Task 5: GitHub Action and README

**Files:**
- Create: `action.yml`, `.github/workflows/self-test.yml`, `README.md`

**Interfaces:**
- Consumes: the CLI from Task 4.
- Produces: action inputs `path` (default `.`), `php-version` (default `8.3`), `comment` (default `true`). Output `report` (the report text).

- [ ] **Step 1:** Write `action.yml` (composite): `shivammathur/setup-php@v2` with `php-version` input; `composer install --no-dev --no-interaction` in `${{ github.action_path }}`; run `${{ github.action_path }}/bin/wp-php-modernizer "$INPUT_PATH"` capturing stdout to a file and to the `report` output (multiline output syntax); if `comment` is `true` and the event is `pull_request`, post the report in a fenced code block under the marker `<!-- wp-php-modernizer -->`, updating the existing comment with that marker if one exists (`gh api` list/patch/post), using `GH_TOKEN: ${{ github.token }}`. Step fails only if the CLI exits 2.

- [ ] **Step 2:** Write `.github/workflows/self-test.yml`: on `pull_request` and `push` to `main`, run PHPUnit, then `uses: ./` with `path: tests/fixtures/sample-plugin`, and assert the `report` output contains `Summary:`. Set `permissions: pull-requests: write`.

- [ ] **Step 3:** Verify: `actionlint` (install with `brew install actionlint` if missing) on both YAML files. Expected: no errors. Real run happens on first push.

- [ ] **Step 4:** Write `README.md`: what it does (report only, 8.1/8.3 labels), CLI install and usage, example output, the Action workflow snippet including `permissions: pull-requests: write`, and a note that 8.3 suggestions are fewer by nature. Run the `sounds-like-me` voice pass and a separate em-dash/AI-ism scan on the README prose.

- [ ] **Step 5: Commit** `git add -A && git commit -m "feat: GitHub Action and README"`
