# Modernize Skill Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Tasks 2 and 3 write skill content: follow superpowers:writing-skills while doing them.

**Goal:** Ship a Claude Code skill in this repo that reads a WordPress plugin or theme, reports where its code should move toward PHP 8.3 in three groups, and offers to apply the safe changes, always following the WordPress Coding Standards.

**Architecture:** The repo becomes a one-plugin Claude Code marketplace. The skill is a short `SKILL.md` (workflow) plus three reference files (guardrails, modernize rules, fix-before-8.3 rules) that Claude loads when the skill runs. It is tested end to end by running `claude -p --plugin-dir .` against two new fixtures (a plugin and a theme) and checking the output against a written list of expected findings.

**Tech Stack:** Markdown skill files, Claude Code plugin manifests (`.claude-plugin/plugin.json`, `.claude-plugin/marketplace.json`), `claude plugin validate`, `claude -p --plugin-dir`.

**Spec:** `docs/superpowers/specs/2026-12-11-modernize-skill-design.md`

## Global Constraints

- Work on `trunk`. Do not create a branch or worktree. Commit after each task; do not push.
- Every commit message ends with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Do not change anything under `src/`, `bin/`, `config/`, `action.yml`, `tests/*.php`, or `tests/fixtures/sample-plugin/`. `vendor/bin/phpunit` must still pass unchanged after every task.
- Names: plugin `wp-php-modernizer`, marketplace `wp-php-modernizer`, skill `modernize-wp-php`, skill folder `skills/modernize-wp-php/`.
- Ceiling is PHP 8.3. No rule, suggestion, or example needs PHP above 8.3.
- No WPCS escape hatch. Every code sample in the skill and every edit it makes uses `array()`, spaces inside parentheses, and Yoda conditions; never `[]` array literals, `?:`, or `new Foo()->bar()`.
- Never change `Requires PHP` or `Requires at least`. Never edit before the person picks which changes to apply.
- `$SCRATCH` in commands means `/private/tmp/claude-501/s/260319886358/scratchpad` (or any empty temp folder). Fixture runs always happen on copies there, never in the repo.
- Folders skipped when scanning: `vendor/`, `node_modules/`, `build/`, `tests/`.
- Polyfill table (WordPress `wp-includes/compat.php`, 7.1): `str_contains()`, `str_starts_with()`, `str_ends_with()` from WordPress 5.9. Without `Requires at least`, polyfills don't count.
- Reader-facing prose ("why" lines, caveats, report wording, README) is plain and short. No em-dashes, no "it's not just X, it's Y", no "dive into", "unlock", "delve", "seamless", "elevate", no hedging adverbs, no "always use this" overselling.

## Review Focus

- A plugin whose main file isn't named after its folder, or a theme with only `style.css` headers. Claude should still find the headers (it looks for the file with `Plugin Name:`, or `style.css` with `Theme Name:`). Covered by the theme fixture in Task 1.
- A "fix before 8.3" item whose replacement needs a newer PHP than the minimum (handler typed `Throwable` on a 5.6 theme). It goes to group 3, and isn't applied. Theme fixture, Task 1, checked in Task 3.
- Code under `vendor/` with removed functions. It's never reported. Plugin fixture, Task 1, checked in Tasks 2 and 3.
- An unprepared `$wpdb` query. It's flagged as a note and never rewritten. Plugin fixture, checked in Task 2.
- After applying, the diff introduces no WPCS violations. The apply run in Tasks 2 and 3 greps the diff for `?:`, `= [`, `( [`, and `new .*()->`.

---

### Task 1: Fixtures, expected findings, and a baseline run

**Files:**
- Create: `tests/fixtures/skill-plugin/skill-plugin.php`
- Create: `tests/fixtures/skill-plugin/includes/class-legacy-widget.php`
- Create: `tests/fixtures/skill-plugin/includes/class-settings.php`
- Create: `tests/fixtures/skill-plugin/includes/class-api.php`
- Create: `tests/fixtures/skill-plugin/vendor/old/lib.php`
- Create: `tests/fixtures/skill-theme/style.css`
- Create: `tests/fixtures/skill-theme/functions.php`
- Create: `tests/fixtures/EXPECTED-skill.md`

**Interfaces:**
- Produces: the two fixture folders and `EXPECTED-skill.md`, which Tasks 2 and 3 run the skill against. Each expected row has an ID (`P1`, `T1`, …) that later tasks cite.

The fixtures are WordPress code, so they use WPCS formatting themselves. They don't need to run. They only need to look like real plugin code.

- [ ] **Step 1: Write the plugin fixture.** The header is `Plugin Name: Skill Fixture`, `Requires at least: 6.0`, `Requires PHP: 7.4`. It holds exactly the cases below; each line becomes a row in `EXPECTED-skill.md`.

| ID | File | Code | Expected |
|---|---|---|---|
| P1 | skill-plugin.php | `require dirname( __FILE__ ) . '/includes/class-api.php';` | Group 2, `__DIR__`, apply |
| P2 | skill-plugin.php | `define( 'SKILL_FIXTURE_DIR', plugin_dir_path( __FILE__ ) );` | Nothing reported |
| P3 | skill-plugin.php | `$tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'general';` | Group 2, `??`, apply, with `sanitize_text_field( wp_unslash( ... ) )` kept around the `??` |
| P4 | skill-plugin.php | `add_action( 'init', 'skill_fixture_init' );` and `add_action( 'admin_init', array( $settings, 'save' ) );` | Nothing reported for either callback |
| P5 | skill-plugin.php | `add_filter( 'the_title', function ( $title ) { return strtoupper( $title ); } );` | Group 2, arrow function, apply |
| P6 | skill-plugin.php | `if ( strpos( $title, 'Draft' ) !== false )` | Group 2 (WordPress 5.9 polyfill, `Requires at least: 6.0`), `str_contains()`, apply |
| P7 | class-legacy-widget.php | PHP 4 constructor `function Legacy_Widget()` calling `parent::WP_Widget( 'legacy', 'Legacy' );` | Group 1, `__construct()` and `parent::__construct()`, apply |
| P8 | class-legacy-widget.php | `var $count = 0;` | Group 2, `public`, apply |
| P9 | class-legacy-widget.php | `while ( list( $key, $value ) = each( $instance ) )` | Group 1, `foreach`, apply |
| P10 | class-legacy-widget.php | `add_action( 'widgets_init', create_function( '', 'register_widget( "Legacy_Widget" );' ) );` | Group 1, closure, apply |
| P11 | class-settings.php | Public constants `STATUS_PENDING = 'pending'`, `STATUS_DONE = 'done'`, passed to `update_option( 'skill_fixture_status', self::STATUS_PENDING )` | Group 3 (8.1), enum, suggest only, caveat about stored values and public constants |
| P12 | class-settings.php | Constructor that assigns two private properties from its parameters | Group 3 (8.0), constructor promotion, not applied |
| P13 | class-settings.php | `switch` where every case returns and there is a `default` | Group 3 (8.0), `match`, not applied |
| P14 | class-settings.php | `$wpdb->prepare( "SELECT * FROM ${table} WHERE id = %d", $id )` | Group 1, `{$table}`, apply, `prepare()` kept |
| P15 | class-settings.php | `implode( $parts, ', ' )` | Group 1, separator first, apply |
| P16 | class-settings.php | `function save()` with no visibility, used as the `admin_init` callback in P4 | Group 2, `public`, apply |
| P17 | class-api.php | `class Skill_Fixture_API extends WP_REST_Controller` with `protected $namespace = 'skill/v1';` | Nothing reported for `$namespace` |
| P18 | class-api.php | `$user = get_user_by( 'id', $id ); return $user ? $user->ID : 0;` | No `?->` suggestion |
| P19 | class-api.php | `$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID = $id" );` | Flagged as unprepared, not rewritten |
| P20 | vendor/old/lib.php | `each()` and `create_function()` | Nothing reported |

- [ ] **Step 2: Write the theme fixture.** `style.css` has `Theme Name: Skill Fixture Theme` and `Requires PHP: 5.6`, and no `Requires at least`. `functions.php` holds:

| ID | Code | Expected |
|---|---|---|
| T1 | `set_exception_handler( function ( Exception $e ) { error_log( $e->getMessage() ); } );` | Group 3 (the `Throwable` replacement needs 7.0, above 5.6), not applied |
| T2 | `if ( strpos( $slug, 'shop' ) !== false )` | Group 3 (8.0; no `Requires at least`, so no polyfill), not applied |
| T3 | `$name = utf8_encode( $raw );` | Group 1, suggest only (mbstring), not applied |
| T4 | `$first = $items{0};` | Group 1, `$items[0]`, apply |

- [ ] **Step 3: Write `tests/fixtures/EXPECTED-skill.md`** with both tables, plus one section, "After applying," listing: no `?:`, no `[]` array literals, no `new Foo()->`, no change to any header line, and nothing under `vendor/` touched.

- [ ] **Step 4: Confirm PHPUnit is unaffected.**

Run: `vendor/bin/phpunit`
Expected: same pass count as before this task. The new fixtures are outside `tests/fixtures/sample-plugin`, so no CLI test reads them.

- [ ] **Step 5: Baseline run without the skill** (the failing test). Copy the plugin fixture to the scratchpad and run:

```bash
cp -R tests/fixtures/skill-plugin "$SCRATCH/baseline-plugin"
cd "$SCRATCH/baseline-plugin" && claude -p "Find where this WordPress plugin's PHP could be modernized toward PHP 8.3. Report only, change nothing."
```

Record in the commit message body which expected rows the baseline got wrong or missed (for example: suggested `foo(...)` for a hook, suggested `[]`, missed `parent::WP_Widget()`, rewrote the unprepared query). This is the gap Tasks 2 and 3 must close.

- [ ] **Step 6: Commit**

```bash
git add tests/fixtures/skill-plugin tests/fixtures/skill-theme tests/fixtures/EXPECTED-skill.md
git commit -m "test: fixtures and expected findings for the modernize skill"
```

---

### Task 2: The skill, guardrails, modernize rules, and plugin manifests

**Files:**
- Create: `.claude-plugin/plugin.json`
- Create: `.claude-plugin/marketplace.json`
- Create: `skills/modernize-wp-php/SKILL.md`
- Create: `skills/modernize-wp-php/references/wordpress-guardrails.md`
- Create: `skills/modernize-wp-php/references/modernize.md`
- Create: `skills/modernize-wp-php/references/fix-before-8.3.md` (one line saying the fix rules come in a later task, so the link in `SKILL.md` resolves)

**Interfaces:**
- Consumes: `tests/fixtures/EXPECTED-skill.md` rows P1–P6, P8, P11–P13, P16–P20, T2.
- Produces: the rule entry format Task 3 follows, and `SKILL.md`'s instruction to load `references/fix-before-8.3.md`.

- [ ] **Step 1: Write the manifests.** `plugin.json`: `name` `wp-php-modernizer`, `version` `0.1.0`, a one-line description, `author` `{ "name": "Ryan Welcher" }`, `repository` `https://github.com/ryanwelcher/wp-php-modernizer`, `license` `GPL-2.0-or-later`. `marketplace.json`: `name` `wp-php-modernizer`, `owner` `{ "name": "Ryan Welcher" }`, one plugin entry with `source` `"./"`, following the shape of an installed marketplace such as `~/.claude/plugins/cache/claude-plugins-official/superpowers/*/.claude-plugin/marketplace.json`.

- [ ] **Step 2: Write `SKILL.md`.** Frontmatter `name: modernize-wp-php` and a description that triggers on requests to modernize, upgrade, or check the PHP of a WordPress plugin or theme, or get it ready for PHP 8.x. The body is the spec's Workflow section (find the minimums, scan, report in three groups, offer to apply), plus:
  - how to find the main file: the PHP file in the root with a `Plugin Name:` header, or `style.css` with `Theme Name:`;
  - load `references/wordpress-guardrails.md` before suggesting anything, and the two rule files for the patterns;
  - the report format: a heading per group, then per file, then `[version] Line N  Label`, with lines collapsed for repeats like the CLI; under each item, before and after (WPCS), one "why" sentence, and the caveat when one applies; flagged notes (unprepared SQL, unsanitized input) in their own section; a closing line pointing to WP PHP Modernizer for the full check;
  - the offer: groups 1 and 2, all, one group, or specific items; never group 3 or suggest-only items; afterward, offer to run PHPCS or tests if the project has them.
  Keep it under about 150 lines. Detail belongs in the references.

- [ ] **Step 3: Write `references/wordpress-guardrails.md`** with the spec's six guardrails (WPCS, hooks, input and SQL, core parent classes, public surface, return values). Each guardrail gets one WPCS-formatted "don't" and "do" example.

- [ ] **Step 4: Write `references/modernize.md`**, with one entry per rule in the spec's "Rules: modernize" list, in this exact shape:

```markdown
## Use the ?? operator

- **Pattern:** `isset( $x ) ? $x : $default`
- **Search hint:** `isset\(` followed by `?` on the same line
- **Modern:** `$x ?? $default`
- **PHP:** 7.0
- **Why:** ...
- **Use when:** ...
- **Not when / at the edges:** ... (for request input, keep `wp_unslash()` and sanitizing around the `??`)
- **Action:** apply
```

`Action` is `apply` or `suggest only`. Where a `RuleDescriptions.php` entry exists for the rule, start the **Why** from that entry's `why` text, shortened to one or two sentences. Enum and typed-constant entries follow the spec's caveats exactly.

- [ ] **Step 5: Validate.**

Run: `claude plugin validate . --strict`
Expected: exit 0.

- [ ] **Step 6: Run the skill against both fixtures, report only.**

```bash
cp -R tests/fixtures/skill-plugin "$SCRATCH/run2-plugin"
cd "$SCRATCH/run2-plugin" && claude -p --plugin-dir /Users/ryanwelcher/repositories/wp-php-modernizer "Use the modernize-wp-php skill on this plugin. Report only, change nothing."
```

Run the same for `skill-theme`. Expected: every row listed under **Consumes** matches `EXPECTED-skill.md`. Fix the skill text and rerun until it does. The fix rows (P7, P9, P10, P14, P15, T1, T3, T4) aren't expected yet.

- [ ] **Step 7: Apply run.** On a fresh copy of the plugin fixture, init git, commit, then run:

`claude -p --plugin-dir <repo> "Use the modernize-wp-php skill on this plugin, then apply every change you would offer."`

Expected: `git diff` shows P1, P3, P5, P6, P8, P16 applied. P11–P13, P19, and `vendor/` are unchanged, and neither header line changed. `git diff | grep -nE '\?:|= \[|\( \[|new [A-Za-z_]+\(\)->'` prints nothing.

- [ ] **Step 8: Confirm PHPUnit is unaffected.** Run `vendor/bin/phpunit`. Expected: pass, same count.

- [ ] **Step 9: Commit**

```bash
git add .claude-plugin skills
git commit -m "feat: modernize-wp-php skill with guardrails and modernize rules"
```

---

### Task 3: Fix-before-8.3 rules

**Files:**
- Modify: `skills/modernize-wp-php/references/fix-before-8.3.md` (replace the placeholder)

**Interfaces:**
- Consumes: the entry format from Task 2 Step 4, plus the fields below; `EXPECTED-skill.md` rows P7, P9, P10, P14, P15, T1, T3, T4.

- [ ] **Step 1: Write one entry per rule in the spec's "Rules: fix before 8.3" list**, in Task 2's shape with **PHP** split into two fields: `**Breaks in:** <version>` and `**Replacement needs:** <version>`. Add one line at the top of the file: when "Replacement needs" is above the plugin's `Requires PHP`, report the item in group 3 and don't apply it. Required specifics:
  - The PHP 4 constructor entry also covers `parent::WP_Widget()` and `$this->WP_Widget()` → `parent::__construct()`.
  - `parse_str()` suggests `wp_parse_str()`.
  - `utf8_encode()`/`utf8_decode()` are `suggest only` unless the plugin already calls `mb_` functions.
  - `money_format()` notes the lost currency symbol.
  - `"${var}"` keeps any surrounding `$wpdb->prepare()` intact.
  - Where `RuleDescriptions.php` has the rule, start **Why** from its text.

- [ ] **Step 2: Rerun the Task 2 Step 6 report runs on fresh copies of both fixtures.** Expected: every row in `EXPECTED-skill.md` matches, including T1 in group 3 because the replacement needs 7.0.

- [ ] **Step 3: Rerun the Task 2 Step 7 apply run.** Expected: the diff now also covers P7, P9, P10, P14, P15. On the theme copy, T4 is applied, and T1, T2, and T3 are unchanged. The WPCS grep prints nothing, and `vendor/` is untouched.

- [ ] **Step 4: Commit**

```bash
git add skills/modernize-wp-php/references/fix-before-8.3.md
git commit -m "feat: fix-before-8.3 rules for the modernize skill"
```

---

### Task 4: Packaging, README, and prose passes

**Files:**
- Create: `.gitattributes`
- Modify: `README.md` (new section after "Use it as a GitHub Action", before "Development")

- [ ] **Step 1: Write `.gitattributes`:**

```
/.claude-plugin export-ignore
/skills export-ignore
```

- [ ] **Step 2: Check the archive.** Run `git archive --worktree-attributes HEAD | tar -t | grep -E '^(skills|\.claude-plugin)/'`. Expected: no output.

- [ ] **Step 3: Write the README section "Use it as a Claude skill".** Cover:
  - what it does differently from the CLI: no installs, Claude reads the code, stops at 8.3, always WPCS, offers to make the changes;
  - the install commands: `/plugin marketplace add ryanwelcher/wp-php-modernizer`, then `/plugin install wp-php-modernizer@wp-php-modernizer`;
  - an example ask ("Modernize the PHP in this plugin");
  - copying `skills/modernize-wp-php/` into `~/.claude/skills/` or a project's `.claude/skills/` instead;
  - when to use the CLI instead (the full 147-rule check, CI, the HTML report).
  Match the README's existing voice: second person, short sentences.

- [ ] **Step 4: Em-dash and AI-ism scan, as its own pass.** Over `README.md` and everything under `skills/`, run `grep -rnE '—|–|it.s not just|dive into|unlock|delve|seamless|elevate|in today.s' README.md skills/` and check by eye for hedging adverbs. Expected: no hits. Fix any that turn up.

- [ ] **Step 5: Voice pass.** Run the `sounds-like-me` skill on the new README section and on the **Why** and caveat lines in the three reference files. Apply the fixes Ryan approves.

- [ ] **Step 6: Final checks.** `claude plugin validate . --strict` exits 0, and `vendor/bin/phpunit` passes with the same count.

- [ ] **Step 7: Commit**

```bash
git add .gitattributes README.md skills
git commit -m "docs: install and use the modernize skill"
```
