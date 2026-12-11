# Paste-Anywhere Prompt Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a file-creation rule to the `modernize-wp-php` skill, then put a self-contained prompt in the README that any code-aware agent can run to do the same audit and offer the same changes.

**Architecture:** The prompt is one fenced block inside a collapsible section of a new README section. It's a hand-condensed version of the skill: workflow, guardrails, file-creation rule, one line per rule, and the report template. Both are tested end to end against the existing fixtures, plus one new fixture case that makes an apply run create an enum file.

**Tech Stack:** Markdown; `claude -p`, `codex exec`, `cursor-agent -p` for test runs; `phpcs --standard=WordPress-Core` (WPCS 3 at `~/.composer/vendor/bin/phpcs`).

**Spec:** `docs/superpowers/specs/2026-12-11-modernize-prompt-design.md`. Also read the skill's own spec, `docs/superpowers/specs/2026-12-11-modernize-skill-design.md`, for the rules the prompt condenses.

## Global Constraints

- Work on `trunk`. No branch or worktree. Commit after each task. Don't push.
- Every commit message ends with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- Don't change `src/`, `bin/`, `config/`, `action.yml`, or `tests/*.php`. `vendor/bin/phpunit` stays at `OK (220 tests, 682 assertions)`.
- Fixture runs happen on copies in `$SCRATCH` = `/private/tmp/claude-501/s/260319886358/scratchpad`, never in the repo. Each copy is `git init`ed and committed before the run, so `git diff` shows exactly what the agent changed.
- Claude runs use `env -u ANTHROPIC_API_KEY claude -p "<prompt>" ...`. Put the prompt before any flag that takes a list.
- PHP ceiling 8.3, WPCS always, no edits to `Requires PHP` or `Requires at least`, nothing under `vendor/` touched.
- File-creation rule, exact substance (both skill and prompt): create a file only when a change needs one or clearly benefits from one; list it with its path in the report before creating it; put it next to related files and follow the plugin's naming (classes: `class-` plus the class name, lowercase, with hyphens; enums, interfaces, and traits: a lowercase hyphenated name such as `enum-status.php`, which WordPress-Core accepts); make sure it's loaded (a `require` beside the existing ones, or the plugin's autoloader); one structure per file, a file docblock, tabs, and `defined( 'ABSPATH' ) || exit;` only when the plugin's other files have it.
- Prose rules for the README section: no em-dashes, no "it's not just X, it's Y", no "dive into", "unlock", "delve", "seamless", "elevate", no hedging adverbs.

## Review Focus

- An agent that ignores "report only" and edits anyway. Every report run checks `git diff --stat` is empty. (Tasks 1 and 2.)
- An agent that creates files nobody needed: helper classes, config files, docs. Every apply run lists new files with `git status --porcelain | grep '^??'`, and only the enum file from P21 may appear. (Tasks 1 and 2.)
- A new file that's never loaded. The P21 check greps for a `require` of the new file, or an autoloader that maps it. (Tasks 1 and 2.)
- A prompt that breaks the README's code fence. The prompt contains code samples, so the block uses four backticks, and Task 2 checks the extracted prompt starts and ends where expected. (Task 2.)
- Group drift in other agents, like typed properties, `#[\Override]`, or advice to bump the header. Task 2 compares each agent's report with `EXPECTED-skill.md` and records the differences.

---

### Task 1: File-creation rule in the skill, with a fixture that exercises it

**Files:**
- Create: `tests/fixtures/skill-plugin/includes/class-queue.php`
- Modify: `tests/fixtures/skill-plugin/main.php` (add a `require` for the new class, beside the others)
- Modify: `tests/fixtures/EXPECTED-skill.md` (row P21, and a "File creation (PHP 8.1 copy)" section)
- Modify: `plugin/skills/modernize-wp-php/SKILL.md` (apply step)
- Modify: `plugin/skills/modernize-wp-php/references/modernize.md` (enum entry)

**Interfaces:**
- Produces: row P21 and the "File creation" checks that Task 2 reuses for the prompt.

- [ ] **Step 1: Add the fixture.** `class-queue.php` holds `class Skill_Fixture_Queue` with two private constants, `PRIORITY_LOW = 'low'` and `PRIORITY_HIGH = 'high'`, a private `$priority` property defaulting to `self::PRIORITY_LOW`, a `bump()` method that sets it to `self::PRIORITY_HIGH`, and an `is_urgent()` method that returns `self::PRIORITY_HIGH === $this->priority`. Nothing stores or shares the values. In `main.php`, add `require dirname( __FILE__ ) . '/includes/class-queue.php';` after the other three, matching their style so P1 still covers every `require`.

- [ ] **Step 2: Add the expected results.** Row P21: `class-queue.php`, private `PRIORITY_*` constants, "Group 3 (8.1), enum, apply when the minimum allows". Then a section headed "File creation (copy with `Requires PHP: 8.1`)": P21 lands in group 2; the report names the new file before creating it; exactly one new file appears, under `includes/`, with a lowercase hyphenated name; it holds only the enum, a file docblock, and tabs; it's loaded by a `require` in `main.php`; `class-queue.php` uses the enum's cases; `phpcs --standard=WordPress-Core` reports no errors in the new file; no other new files.

- [ ] **Step 3: Run the current skill on an 8.1 copy (RED).** Copy `skill-plugin`, change its header to `Requires PHP: 8.1`, `git init` and commit, then run:

`env -u ANTHROPIC_API_KEY claude -p "Use the modernize-wp-php skill on this plugin, then apply every change you would offer." --plugin-dir <repo>/plugin --allowedTools "Edit,Write,Read,Grep,Glob"`

Check against the "File creation" list. Record which checks fail (for example: enum declared inside `class-queue.php`, new file not required, no docblock, not listed in the report first). If every check passes, record that the rule is still needed for consistency with the prompt, and continue.

- [ ] **Step 4: Add the rule to the skill.** In `SKILL.md` step 4, add a "Creating files" list with the Global Constraints rule. Also add one line to step 3: when a change creates a file, list the path in that item's After. In `modernize.md`'s enum entry, add to **Not when / at the edges**: "The enum goes in its own file; see Creating files in SKILL.md." Keep `SKILL.md` under about 160 lines.

- [ ] **Step 5: Rerun Step 3 on a fresh 8.1 copy (GREEN).** Expected: every "File creation" check passes. Also confirm `git diff` doesn't change either header.

- [ ] **Step 6: Regression check on the 7.4 fixtures.** Run the report-only runs for `skill-plugin` and `skill-theme` from the README's Development steps. Expected: every row in `EXPECTED-skill.md`, including the new P21 in group 3, and an empty `git diff --stat`.

- [ ] **Step 7: Validate and test.** `claude plugin validate plugin --strict` passes. `vendor/bin/phpunit` passes with the same count.

- [ ] **Step 8: Commit**

```bash
git add tests/fixtures plugin/skills
git commit -m "feat: rules for creating files in the modernize skill"
```

---

### Task 2: The prompt in the README, tested in three agents

**Files:**
- Modify: `README.md` (new section "Use it with any AI agent", after "Use it as a Claude skill", before "Development")

**Interfaces:**
- Consumes: `EXPECTED-skill.md` (all rows, plus "File creation"), and the skill's reference files as the source for the rule list.

- [ ] **Step 1: Write the README section.** A short intro covers what the prompt is (the third way in, for agents other than Claude Code with the skill), that it needs an agent with the code open, that it audits and offers changes but never builds new features, and that the skill and CLI go further. Then:

```html
<details>
<summary>Show the prompt</summary>

````text
...prompt...
````

</details>
```

The prompt, in this order: the task; finding the minimums (plugin header or `style.css`, then `composer.json`, else ask), the polyfill table, the folders to skip; the three groups and how items land in them, including the `Throwable` exception; the six guardrails; the file-creation rule; the rule list, with one line per rule from `fix-before-8.3.md` and `modernize.md` (pattern → modern form, version, and "suggest only" where it applies); the report template from `SKILL.md`; the offer and apply rules. It ends with: "Start by finding the plugin or theme's minimums, then give me the report. Don't change anything until I pick." Target about 1,500 words.

- [ ] **Step 2: Extract the prompt and check it.** Write a scratch script that prints the text between the four-backtick fences in the README section to `$SCRATCH/prompt.txt`. Expected: the first line is the task line, the last line is the "Start by finding…" line, and `grep -c '```' prompt.txt` is even. Also check that every rule heading in the two reference files has a line in the prompt: `grep -h '^##* ' references/*.md` gives the names, and each one's key function or syntax appears in `prompt.txt`.

- [ ] **Step 3: Report runs in Claude Code without the skill.** On fresh copies of `skill-plugin` and `skill-theme`:

`env -u ANTHROPIC_API_KEY claude -p "$(cat $SCRATCH/prompt.txt) Report only." --allowedTools "Read,Grep,Glob"`

Expected: every `EXPECTED-skill.md` row matches, and `git diff --stat` is empty. Fix the prompt and rerun until they do.

- [ ] **Step 4: Apply runs in Claude Code without the skill.** Run the plugin copy (7.4), the theme copy, and an 8.1 plugin copy, with the prompt followed by "Apply every change you would offer." and `--allowedTools "Edit,Write,Read,Grep,Glob"`. Expected: the same diffs as the skill's apply runs (see `EXPECTED-skill.md` and "After applying"), the 8.1 copy passes the "File creation" checks, and the phpcs errors on each changed file are no higher than before.

- [ ] **Step 5: Codex and Cursor, best effort.** For each copy in Steps 3 and 4:

`codex exec -s workspace-write --skip-git-repo-check -C <copy> "<prompt> Report only."` (and the apply variant)

`cursor-agent -p --force --trust --workspace <copy> "<prompt> Report only."` (and the apply variant)

Record, for each agent, which expected rows it matched, any extra or missing items, and whether it edited during a report-only run. Fix the prompt for problems that show up in more than one agent. A problem in just one agent goes into the final notes. If an agent can't run non-interactively, or needs a login, record that and skip it.

- [ ] **Step 6: Prose passes.** Run the em-dash and AI-ism grep over the new README section. Expected: no hits. Then run `sounds-like-me` on the section's intro (not the prompt body) and hold its findings for Ryan.

- [ ] **Step 7: Validate and test.** `vendor/bin/phpunit` passes with the same count.

- [ ] **Step 8: Commit**

```bash
git add README.md
git commit -m "docs: paste-anywhere prompt for any AI agent"
```
