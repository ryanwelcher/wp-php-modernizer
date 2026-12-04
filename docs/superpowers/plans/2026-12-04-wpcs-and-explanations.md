# WPCS by Default and Suggestion Explanations Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Stop suggesting changes that break the WordPress Coding Standards unless `--ignore-wpcs` is passed, then explain every suggestion in the HTML report with a link to the PHP manual.

**Architecture:** A list of WPCS-conflicting Rector rules is passed to the Rector config through an environment variable and added to `skip()`, so no output ever sees them. `RuleDescriptions` grows from a label per rule to label, explanation and php.net URL, and `HtmlReport` renders the last two under each suggestion's title.

**Tech Stack:** PHP 8.1+, Rector (dry-run, JSON output), PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-04-wpcs-default-design.md` (Tasks 1-2), then `docs/superpowers/specs/2026-12-04-explanations-design.md` (Tasks 3-7).

## Global Constraints

- Work on `trunk`. Do not create a branch or worktree. Commit after each task; do not push.
- Every commit message ends with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- The three WPCS-conflicting rules, exactly: `Rector\Php54\Rector\Array_\LongArrayToShortArrayRector`, `Rector\Php53\Rector\Ternary\TernaryToElvisRector`, `Rector\Php84\Rector\MethodCall\NewMethodCallWithoutParenthesesRector`.
- The flag is `--ignore-wpcs`. Usage line: `Usage: wp-php-modernizer [path] [--html=<file>] [--ignore-wpcs]`.
- Terminal output and the GitHub Action comment get no explanations or links. `RuleDescriptions::describe()` keeps returning today's labels for rules that already have one.
- Every manual URL starts with `https://www.php.net/manual/en/`. Point it at the function or feature page; when no single page fits, use that version's migration guide page (for example `https://www.php.net/manual/en/migration80.incompatible.php`).
- Explanations are two or three plain sentences on what the newer way does better for the reader. No hype ("always", "elevate", "unlock", "seamless"), no em-dashes, no "it's not just X, it's Y", no "dive into" or "delve". Labels follow the existing style: an imperative under about 45 characters ("Use str_contains()", "Make property readonly").
- The HTML report stays one self-contained file. Links are plain `<a href>` that open in the same tab.

## Review Focus

- `--ignore-wpcs` placed before the path, after it, or next to `--html` in either order is accepted. Test in Task 2.
- A file whose only suggestions conflict with WPCS (only `array()` calls) produces "No suggestions found." by default, not an empty file heading. Test in Task 2.
- A rule with no entry (a future Rector rule) renders its fallback label with no explanation paragraph and no empty link. Test in Task 3.
- Explanation text and URLs are HTML-escaped, since several explanations will contain `<`, `>`, `&`, `?->` or `<=>`. Test in Task 3.
- The explanation appears once per suggestion block, not once per line number. Test in Task 3.

---

### Task 1: Skip WPCS-conflicting rules in Rector

**Files:**
- Create: `src/WpcsConflicts.php`
- Create: `tests/fixtures/sample-plugin/includes/class-wpcs.php`
- Modify: `src/RectorRunner.php`
- Modify: `config/shared.php`
- Test: `tests/AnalyzerTest.php`

**Interfaces:**
- Produces: `WpcsConflicts::RULES` (`list<class-string>`, the three rules above, each with its handbook quote as a comment). `RectorRunner::__construct(bool $ignoreWpcs = false)`. Environment variable `WP_PHP_MODERNIZER_SKIP_RULES`, comma-separated rule classes, empty when `$ignoreWpcs` is true.
- Note: the spec said the flag passes through `Analyzer::analyze()`. A `RectorRunner` constructor argument does the same job and leaves `run()`'s signature alone, so the anonymous subclass in `test_rector_runs_once_per_rule_not_once_per_file_and_rule` keeps working. `Analyzer` is unchanged.

- [ ] **Step 1: Add the fixture**

`includes/class-wpcs.php` triggers the two conflicting rules the fixture doesn't already cover, and nothing else:

```php
<?php

// WPCS-conflicting modernizations: short ternary (5.3), new without parentheses (8.4).
function sample_wpcs_title( $title ) {
	$title = $title ? $title : 'Untitled';

	return ( new ArrayObject( array( $title ) ) )->count();
}
```

If Rector reports different line numbers in Step 5, update the expected lines in the test to match.

- [ ] **Step 2: Write the failing tests in `tests/AnalyzerTest.php`**

- In `test_labels_each_suggestion_with_the_version_that_introduced_it`, delete the `LongArrayToShortArrayRector` row.
- Replace `test_every_short_array_is_reported` with:

```php
public function test_wpcs_conflicts_are_not_suggested_by_default(): void
{
    $rules = array_map(static fn (Suggestion $s): string => $s->rule, self::$result->suggestions);

    foreach (WpcsConflicts::RULES as $rule) {
        self::assertNotContains($rule, $rules);
    }
}

public function test_ignore_wpcs_brings_conflicts_back(): void
{
    $result = (new Analyzer(new RectorRunner(ignoreWpcs: true)))->analyze(self::FIXTURE);
    $lines = static fn (string $file, string $rule): array => array_values(array_map(
        static fn (Suggestion $s): int => $s->line,
        array_filter($result->suggestions, static fn (Suggestion $s): bool => $s->file === $file && str_ends_with($s->rule, '\\' . $rule)),
    ));

    self::assertSame([5, 9], $lines('includes/class-legacy-syntax.php', 'LongArrayToShortArrayRector'));
    self::assertSame([5], $lines('includes/class-wpcs.php', 'TernaryToElvisRector'));
    self::assertSame([7], $lines('includes/class-wpcs.php', 'NewMethodCallWithoutParenthesesRector'));
}
```

- [ ] **Step 3: Run the tests to verify they fail**

Run: `vendor/bin/phpunit --filter 'wpcs' tests/AnalyzerTest.php`
Expected: FAIL. `WpcsConflicts` not found, and `RectorRunner` has no `ignoreWpcs` parameter.

- [ ] **Step 4: Implement**

- `src/WpcsConflicts.php`: `final class WpcsConflicts` with `public const RULES`.
- `RectorRunner`: constructor `public function __construct(private readonly bool $ignoreWpcs = false)`. In `run()`, set `$env['WP_PHP_MODERNIZER_SKIP_RULES'] = $this->ignoreWpcs ? '' : implode(',', WpcsConflicts::RULES);`.
- `config/shared.php`: read the variable with `array_filter(explode(',', (string) getenv('WP_PHP_MODERNIZER_SKIP_RULES')))` and append those rule classes to the existing `$config->skip([...])` array.

- [ ] **Step 5: Run the whole suite**

Run: `vendor/bin/phpunit`
Expected: PASS. `test_reports_on_fixture` and the HTML tests still pass because the fixture still has 5.4+ suggestions from other rules (7.0, 7.4, 8.x).

- [ ] **Step 6: Commit**

```bash
git add src/WpcsConflicts.php src/RectorRunner.php config/shared.php tests/AnalyzerTest.php tests/fixtures/sample-plugin/includes/class-wpcs.php
git commit -m "feat: skip suggestions that conflict with WPCS by default"
```

### Task 2: `--ignore-wpcs` flag and README

**Files:**
- Modify: `bin/wp-php-modernizer`
- Modify: `README.md`
- Test: `tests/CliTest.php`

**Interfaces:**
- Consumes: `RectorRunner::__construct(bool $ignoreWpcs = false)` from Task 1.

- [ ] **Step 1: Write the failing tests in `tests/CliTest.php`**

```php
public function test_wpcs_conflicts_are_hidden_by_default(): void
{
    [$code, $out] = $this->runCli(self::FIXTURE);

    self::assertSame(0, $code);
    self::assertStringNotContainsString('Use short array syntax []', $out);
}

public function test_ignore_wpcs_flag_in_any_position(): void
{
    $dir = $this->tempDir();

    foreach ([[self::FIXTURE, '--ignore-wpcs'], ['--ignore-wpcs', self::FIXTURE], ['--ignore-wpcs', '--html=r.html', realpath(self::FIXTURE)]] as $args) {
        [$code, $out] = $this->runCliArgs($args, $dir);

        self::assertSame(0, $code, implode(' ', $args));
        self::assertStringContainsString('Use short array syntax []', $out, implode(' ', $args));
    }
}

public function test_file_with_only_wpcs_conflicts_has_no_suggestions(): void
{
    $dir = $this->tempDir();
    file_put_contents($dir . '/arrays.php', "<?php\n\n\$a = array( 1, 2 );\n");

    [$code, $out] = $this->runCli($dir);

    self::assertSame(0, $code);
    self::assertSame('No suggestions found.', trim($out));
}

public function test_usage_lists_ignore_wpcs(): void
{
    [, , $stderr] = $this->runCliArgs([self::FIXTURE, '--foo']);

    self::assertStringContainsString('[--ignore-wpcs]', $stderr);
}
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `vendor/bin/phpunit --filter 'wpcs' tests/CliTest.php`
Expected: FAIL. `--ignore-wpcs` is an unknown option, and the usage line lacks it.

- [ ] **Step 3: Implement**

In `bin/wp-php-modernizer`, set the usage line from Global Constraints, parse `--ignore-wpcs` into `$ignoreWpcs = true` before the generic `--` branch, and build `new Analyzer(new RectorRunner(ignoreWpcs: $ignoreWpcs))`.

- [ ] **Step 4: Update the README**

- Regenerate the example: run `php bin/wp-php-modernizer tests/fixtures/sample-plugin` and paste its output and summary into the Example block. It loses the `[5.4] Use short array syntax []` line. Keep `includes/broken.php` out of the example as today.
- Add a section after "Run it locally", in the README's existing voice (short sentences, second person, no em-dashes):
  - It follows the WordPress Coding Standards by default, so it never suggests a change your `phpcs` run would reject.
  - The three skipped suggestions and the PHP version of each: short array syntax `[]` (5.4), the short ternary `?:` (5.3), `new` without parentheses (8.4).
  - If your plugin doesn't follow WPCS, add `--ignore-wpcs` to get them back, with a command example.

- [ ] **Step 5: Run the whole suite**

Run: `vendor/bin/phpunit`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add bin/wp-php-modernizer tests/CliTest.php README.md
git commit -m "feat: --ignore-wpcs flag"
```

### Task 3: Explanation data and HTML rendering

**Files:**
- Modify: `src/RuleDescriptions.php`
- Modify: `src/RuleVersions.php`
- Modify: `src/HtmlReport.php`
- Test: `tests/RuleDescriptionsTest.php`, `tests/HtmlReportTest.php`

**Interfaces:**
- Produces:
  - `RuleVersions::rules(): array<string, string>`, every rule class the tool loads mapped to its PHP version (the existing private map, made readable).
  - `RuleDescriptions::why(string $ruleClass): ?string` and `RuleDescriptions::manualUrl(string $ruleClass): ?string`, both `null` for a rule with no entry. `describe()` is unchanged in behavior.
  - Entry shape in `RuleDescriptions`: short rule name => `['label' => string, 'why' => string, 'url' => string]`. Short names are unique across all 143 loaded rules today.

- [ ] **Step 1: Write the failing tests**

In `tests/RuleDescriptionsTest.php`:

```php
/** Versions whose rules are fully written. Tasks 4-7 add to this; Task 7 removes the filter. */
private const COVERED = ['8.0'];

/** @return iterable<string, array{string}> */
public static function coveredRules(): iterable
{
    foreach (RuleVersions::rules() as $rule => $version) {
        if (in_array($version, self::COVERED, true)) {
            yield "{$version} {$rule}" => [$rule];
        }
    }
}

#[DataProvider('coveredRules')]
public function test_every_rule_has_label_why_and_manual_link(string $rule): void
{
    self::assertNotSame('', RuleDescriptions::describe($rule));
    self::assertMatchesRegularExpression('/^\S.*[.!?]$/s', (string) RuleDescriptions::why($rule));
    self::assertStringStartsWith('https://www.php.net/manual/en/', (string) RuleDescriptions::manualUrl($rule));
}

public function test_unknown_rule_has_no_explanation(): void
{
    self::assertNull(RuleDescriptions::why('Rector\Foo\BarRector'));
    self::assertNull(RuleDescriptions::manualUrl('Rector\Foo\BarRector'));
}
```

In `tests/HtmlReportTest.php`:

```php
public function test_suggestion_shows_explanation_and_manual_link_once(): void
{
    $html = $this->render([new Suggestion('a.php', 2, self::CONTAINS, '8.0'), new Suggestion('a.php', 5, self::CONTAINS, '8.0')]);

    $why = htmlspecialchars((string) RuleDescriptions::why(self::CONTAINS), ENT_QUOTES);
    $url = htmlspecialchars((string) RuleDescriptions::manualUrl(self::CONTAINS), ENT_QUOTES);
    self::assertSame(1, substr_count($html, '<p class="why">'));
    self::assertStringContainsString("<p class=\"why\">{$why} <a href=\"{$url}\">PHP manual</a></p>", $html);
}

public function test_rule_without_entry_has_no_explanation(): void
{
    $html = $this->render([new Suggestion('a.php', 2, 'Rector\Foo\BarRector', '8.0')]);

    self::assertStringNotContainsString('class="why"', $html);
    self::assertStringNotContainsString('PHP manual', $html);
}
```

The test's `render()` helper already gives every suggestion's rule a diff, so the unknown rule needs nothing extra.

- [ ] **Step 2: Run the tests to verify they fail**

Run: `vendor/bin/phpunit tests/RuleDescriptionsTest.php tests/HtmlReportTest.php`
Expected: FAIL. `RuleVersions::rules()`, `why()` and `manualUrl()` don't exist.

- [ ] **Step 3: Implement**

- `RuleVersions::rules()` returns `self::map()`.
- `RuleDescriptions`: convert `DESCRIPTIONS` to the entry shape. Keep every existing label exactly. Write `why` and `url` for the 8.0 rules (20, listed by `RuleVersions::rules()`), which makes `COVERED = ['8.0']` pass. Entries outside 8.0 may keep only `label` until their task; `why()`/`manualUrl()` return `null` when a key is missing.
- `HtmlReport::files()`: after the `<p class="title">` line, when `why()` is not null, emit `<p class="why">` + escaped why + ` <a href="` + escaped URL + `">PHP manual</a></p>` and a newline. Add CSS for `.why` that matches the report's existing type scale and colors, with a visible `:focus-visible` style on the link.

- [ ] **Step 4: Run the whole suite**

Run: `vendor/bin/phpunit`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add src/RuleDescriptions.php src/RuleVersions.php src/HtmlReport.php tests/RuleDescriptionsTest.php tests/HtmlReportTest.php
git commit -m "feat: explain suggestions in the HTML report"
```

### Tasks 4-6: Write the remaining entries

Each of these is the same task over a different set of versions. Run `php -r 'require "vendor/autoload.php"; foreach (WpPhpModernizer\RuleVersions::rules() as $r => $v) echo "$v $r\n";'` to list the rules in each version.

| Task | Versions | Rules |
|---|---|---|
| 4 | 5.2, 5.3, 5.4, 5.5, 5.6, 7.0 | 35 |
| 5 | 7.1, 7.2, 7.3, 7.4 | 39 |
| 6 | 8.1, 8.2, 8.3, 8.4, 8.5, 8.6 | 49 |

**Files:** Modify `src/RuleDescriptions.php`, `tests/RuleDescriptionsTest.php`.

- [ ] **Step 1: Add the task's versions to `COVERED`**
- [ ] **Step 2: Run** `vendor/bin/phpunit tests/RuleDescriptionsTest.php`. Expected: FAIL, one failure per rule in those versions without an entry.
- [ ] **Step 3: Write the entries.** For each rule, read the rule class's `getRuleDefinition()` under `vendor/rector/rector/rules/` to see exactly what it changes, then write the label (keep existing ones), the why, and the URL by the Global Constraints. Rules that adapt code to a removal or rename (for example `RenameFunctionRector`, `RemoveFuncCallArgRector`, `ArgumentAdderRector`) explain what that PHP version removed or changed and why the old code breaks or warns, and link the migration guide. The three WPCS rules still get entries, since `--ignore-wpcs` shows them.
- [ ] **Step 4: Run** `vendor/bin/phpunit`. Expected: PASS.
- [ ] **Step 5: Commit** with `git commit -m "feat: explanations for PHP <first>-<last> suggestions"`.

### Task 7: Full coverage, link check, prose passes

**Files:**
- Modify: `tests/RuleDescriptionsTest.php`, `phpunit.xml.dist`, `src/RuleDescriptions.php`, `README.md`
- Create: `tests/ManualLinksTest.php`

- [ ] **Step 1: Remove the `COVERED` filter** so `coveredRules()` yields every rule from `RuleVersions::rules()`. Rename it `allRules()`. Run `vendor/bin/phpunit tests/RuleDescriptionsTest.php`. Expected: PASS for all 143.

- [ ] **Step 2: Add `tests/ManualLinksTest.php`**

`#[Group('network')]` on the class. One data-provider test over the distinct URLs from `RuleDescriptions::manualUrl()` for every rule, asserting an HTTP 200 after redirects (use `get_headers()` with a stream context that follows redirects and sets a generic user agent such as `wp-php-modernizer-tests`). In `phpunit.xml.dist`, add `<groups><exclude><group>network</group></exclude></groups>`.

- [ ] **Step 3: Run the link check**

Run: `vendor/bin/phpunit --group network`
Expected: PASS. Fix any URL that fails, then run it again.

- [ ] **Step 4: Em-dash and AI-ism scan, as its own pass**

Run: `grep -nE '—|–|delve|dive into|unlock|elevate|seamless|empower|it.s not just|in today.s' src/RuleDescriptions.php`
Expected: no output. Also read every explanation for hedging adverbs ("simply", "basically", "really", "actually") and remove them.

- [ ] **Step 5: Voice pass**

Invoke the `sounds-like-me` skill on the labels and explanations in `src/RuleDescriptions.php`. Show the findings to Ryan, apply the approved ones, then run `vendor/bin/phpunit` again.

- [ ] **Step 6: README**

In the `--html` paragraph, add one sentence saying each suggestion in the page explains why the change helps and links to the PHP manual.

- [ ] **Step 7: Run the whole suite and a real scan**

Run: `vendor/bin/phpunit` (expected: PASS), then `php bin/wp-php-modernizer ~/repositories/studio/wp-files/wordpress-importer --html=/private/tmp/claude-501/s/831770415917/scratchpad/wordpress-importer-report.html` and open the page. Expected: no short-array, short-ternary or `new`-parentheses suggestions, and every suggestion shows an explanation and a working PHP manual link.

- [ ] **Step 8: Commit**

```bash
git add tests/RuleDescriptionsTest.php tests/ManualLinksTest.php phpunit.xml.dist src/RuleDescriptions.php README.md
git commit -m "test: every rule is explained and every manual link resolves"
```
