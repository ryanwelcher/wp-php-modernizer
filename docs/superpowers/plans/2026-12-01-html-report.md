# HTML Report Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** `wp-php-modernizer <path> --html=<file>` writes a self-contained HTML report with before/after diffs per suggestion.

**Architecture:** The Analyzer already has a diff per rule per file; it now returns them on `AnalysisResult`. A new `PluginName` reads the plugin header. A new `HtmlReport` renders one HTML string from the result. The CLI parses `--html` and writes the file.

**Tech Stack:** PHP ^8.1, PHPUnit ^11. No new dependencies.

**Spec:** `docs/superpowers/specs/2026-12-01-html-report-design.md`

## Global Constraints

- One HTML file: inline CSS and JS, no external requests (no `<link>`, no `src="http`).
- Light and dark mode via `prefers-color-scheme`.
- All plugin-derived text (paths, code, plugin name) is escaped with `htmlspecialchars(..., ENT_QUOTES)`.
- Recommended version comes from `RuleVersions::RECOMMENDED` (`8.3`); the above-recommended note reuses the text report's exact sentence.
- Text report on stdout is unchanged. HTML status messages go to stderr.
- Exit codes unchanged; an unwritable `--html` path exits `2` with `Could not write report: <file>` on stderr.

## Review Focus

1. **Plugin code containing HTML (`<script>`, `&`) in diffs, paths, or the plugin name.** Expected: shown as text, never executed. Test in Task 2.
2. **`--html` before or after the path, and a relative `--html` path.** Expected: both orders work; the file lands relative to the current directory. Test in Task 3.
3. **A suggestion whose rule had no single-rule diff (readonly after promotion).** Expected: the file's combined diff is shown. Test in Task 1.
4. **Large reports (WP Super Cache: 469 suggestions).** Expected: renders, filters still work. Checked manually in Task 3 step 5.
5. **Plugin with no `Plugin Name:` header.** Expected: folder name is used. Test in Task 1.

---

### Task 1: Diffs on the result, and the plugin name

**Files:**
- Modify: `src/AnalysisResult.php`, `src/Analyzer.php`
- Create: `src/PluginName.php`
- Test: `tests/AnalyzerTest.php`, `tests/PluginNameTest.php`

**Interfaces:**
- Produces: `AnalysisResult::__construct(array $suggestions, array $unanalyzed, array $diffs = [])`, `public readonly array $diffs` shaped `array<string $file, array<string $rule, string $diff>>`.
- Produces: `final class PluginName { public static function detect(string $pluginPath): string }`.

- [ ] **Step 1: Write the failing tests.**
  - `AnalyzerTest::test_each_suggestion_has_its_rule_diff`: `diffs['includes/class-settings.php'][<ChangeSwitchToMatchRector FQCN>]` contains `match` and does not contain `readonly`; `diffs['sample-plugin.php'][<StrContainsRector FQCN>]` contains `str_contains`.
  - `AnalyzerTest::test_dependent_rule_gets_the_combined_diff`: `diffs['includes/class-settings.php'][<ReadOnlyPropertyRector FQCN>]` contains `readonly`.
  - `PluginNameTest::test_reads_plugin_name_header`: fixture → `Sample Plugin`.
  - `PluginNameTest::test_falls_back_to_folder_name`: temp dir `my-thing` with a PHP file lacking the header → `my-thing`.
- [ ] **Step 2:** `vendor/bin/phpunit`. Expected: the four new tests FAIL.
- [ ] **Step 3:** Implement. Analyzer stores, for every (file, rule) that produced a suggestion, the diff it used (single-rule file → file diff; multi-rule → rule diff; pending → combined file diff). `PluginName::detect` checks top-level `*.php` files (sorted) for `/^[ \t\/*#@]*Plugin Name:\s*(.+)$/mi` in the first 8 KB; fallback `basename(realpath($path))`.
- [ ] **Step 4:** `vendor/bin/phpunit`. Expected: all PASS.
- [ ] **Step 5:** Commit `feat: expose per-rule diffs and detect plugin name`.

---

### Task 2: HtmlReport

**Files:**
- Create: `src/HtmlReport.php`
- Test: `tests/HtmlReportTest.php`

**Interfaces:**
- Consumes: `AnalysisResult` (Task 1), `RuleDescriptions::describe()`, `RuleVersions::RECOMMENDED`, `RuleVersions::isAboveRecommended()`.
- Produces: `final class HtmlReport { public static function render(AnalysisResult $result, string $pluginName, \DateTimeImmutable $scannedAt): string }`.

- [ ] **Step 1: Write the failing tests** (build `AnalysisResult` by hand):
  - `test_header`: output contains `<!DOCTYPE html>`, `<title>` containing the plugin name, `2026-12-01`, and `PHP 8.3`.
  - `test_escapes_plugin_text`: plugin name `A & B`, file `inc/<script>x.php`, diff line `+echo "<b>";` → contains `A &amp; B`, `&lt;script&gt;`, `&lt;b&gt;`; does not contain `<script>x` or `"<b>"`.
  - `test_diff_lines_are_marked`: diff with `-old();` / `+new();` / ` same();` → contains `class="del"` and `class="add"`.
  - `test_summary_counts_per_version`: two 8.0 and one 5.4 suggestion → contains `5.4` and `8.0` count elements in ascending version order.
  - `test_above_recommended_is_marked`: an 8.4 suggestion → contains `above recommended` marker and the exact sentence `1 suggestion is marked (above recommended). It needs a newer PHP than 8.3, the version WordPress recommends, so only use it if your plugin requires that version.`
  - `test_version_filter_has_a_checkbox_per_version`: versions 5.4 and 8.0 present → one `<input type="checkbox"` with `data-version="5.4"` and one with `data-version="8.0"`.
  - `test_unanalyzed_files_listed`: `includes/broken.php` appears under a "Could not analyze" heading.
  - `test_empty_report`: no suggestions → contains `No suggestions found.`
  - `test_no_external_requests`: output contains no `<link` and no `src="http`.
- [ ] **Step 2:** `vendor/bin/phpunit tests/HtmlReportTest.php`. Expected: FAIL, class not found.
- [ ] **Step 3:** Implement. Structure: header, summary, filter checkboxes, one `<section>` per file with one `<article data-version="…">` per rule (badge, description, `Line`/`Lines` list in the same format as the text report, `<pre>` diff with one `<span class="add|del|ctx">` per line, skipping `---`/`+++` headers), note, unanalyzed list. JS: checkbox change toggles `hidden` on matching articles and hides sections with no visible articles. Text-report helpers stay in `ReportFormatter`; share the note sentence by moving it to `public static function aboveRecommendedNote(int $count): ?string` on `ReportFormatter`.
- [ ] **Step 4:** `vendor/bin/phpunit`. Expected: all PASS.
- [ ] **Step 5:** Commit `feat: HTML report renderer`.

---

### Task 3: `--html` option and README

**Files:**
- Modify: `bin/wp-php-modernizer`, `README.md`
- Test: `tests/CliTest.php`

**Interfaces:**
- Consumes: `HtmlReport::render()`, `PluginName::detect()`.

- [ ] **Step 1: Write the failing tests:**
  - `test_html_option_writes_report`: run with `<fixture> --html=<tmp>/r.html` → exit 0, file exists and contains `Sample Plugin`; stdout still matches the summary regex; stderr contains `HTML report written to`.
  - `test_html_option_before_path_and_relative`: cwd = temp dir, args `--html=out.html <fixture>` → `<tmp>/out.html` exists.
  - `test_unwritable_html_path`: `--html=/nope/dir/r.html` → exit 2, stderr contains `Could not write report: /nope/dir/r.html`.
- [ ] **Step 2:** `vendor/bin/phpunit tests/CliTest.php`. Expected: the three new tests FAIL.
- [ ] **Step 3:** Implement: split `$argv` into `--html=` option and the first non-option argument as path; render with `new \DateTimeImmutable()`; write with `file_put_contents` (suppress warning, check `=== false`).
- [ ] **Step 4:** `vendor/bin/phpunit`. Expected: all PASS.
- [ ] **Step 5:** Manual check: generate a report for WP Super Cache from the scratchpad copy, open it, confirm filters and dark mode.
- [ ] **Step 6:** README: add the `--html` usage under "Run it locally". Run the `sounds-like-me` voice pass and a separate em-dash/AI-ism scan on the new prose.
- [ ] **Step 7:** Commit `feat: --html report option`, push to `trunk`, confirm CI.
