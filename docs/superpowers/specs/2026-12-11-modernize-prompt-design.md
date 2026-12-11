# A paste-anywhere prompt for modernizing WordPress PHP

## Why

This is the third way in, after WP PHP Modernizer (the full Rector check) and the `modernize-wp-php` skill. It's for developers who use an agent other than Claude Code with the skill installed (Cursor, Copilot in VS Code, Codex, or plain Claude Code) and want the same audit without installing anything. They copy one prompt and paste it.

## Goals

- One prompt in the README, in a copy-and-paste block, that a developer pastes into an agent that has their code open.
- The agent audits an existing WordPress plugin or theme, reports in the same three groups as the skill, and offers to make the changes.
- The prompt keeps the skill's scope and guardrails, so reports look the same whichever way someone comes in.
- Any file the agent creates or edits follows the WordPress Coding Standards.

## Non-goals

- Chat windows with no access to the code (ChatGPT, claude.ai). The prompt assumes the agent can read the files itself.
- Creating plugins, themes, or features from nothing.
- Generating the prompt from the skill's files. It's a hand-edited summary.
- Anything above PHP 8.3.

## Anti-goals

- The agent creating files that aren't needed for a modernization.
- Edits before the developer picks which changes to make, or changes to `Requires PHP` or `Requires at least`.
- Code or files that break WPCS.
- Reports that drift in scope from the skill (typed properties, `#[\Override]`, advice to bump the header), as the baseline run without the skill did.

## Approaches

- **A. One self-contained prompt, about 1,500 words.** Chosen. It has the workflow, guardrails, file-creation rule, a condensed rule list (pattern, modern form, PHP version, one line each), and a short report template. It works in any agent with no network access and still pins down scope.
- B. A short prompt of about 300 words. Rejected: each agent decides the scope, so reports drift.
- C. A short prompt that fetches the skill's files from GitHub. Rejected: many agents can't fetch URLs, or ask every time.

## Design

- **Where it lives:** only in the README, in a new "Use it with any AI agent" section after "Use it as a Claude skill". A short intro says what it is and when to use it, then a collapsible `<details>` section ("Show the prompt") holds the prompt in one fenced code block, so GitHub's copy button grabs it whole. There's no separate `PROMPT.md`, so there's only one copy to keep up to date.
- **Prompt contents, in order:**
  1. The task: audit this existing WordPress plugin or theme toward PHP 8.3, report, then offer to make the changes. Never build new features.
  2. Finding `Requires PHP` and `Requires at least` (the plugin header or `style.css`, then `composer.json`, else ask), the polyfill table, and the folders to skip.
  3. The three groups and how items land in them, including "a fix whose replacement needs higher PHP goes to group 3, unless a fix that works everywhere exists."
  4. The guardrails: WPCS, hooks, input and SQL, core parent classes, public surface, return values.
  5. The condensed rule list: every rule in the skill's `fix-before-8.3.md` and `modernize.md`, one line each, marking suggest-only rules.
  6. The report template, matching the skill's.
  7. The offer and apply rules, including file creation (below).
- **Creating and editing files** (prompt and skill alike):
  - Create a file only when a change needs one or clearly benefits from one, such as an enum pulled out of class constants.
  - List the new file in the report, with its path, before creating it.
  - Put it next to related files and follow the plugin's existing naming. For classes, use WPCS naming: `class-` plus the class name, lowercase, with hyphens.
  - Make sure it gets loaded: add a `require` next to the plugin's existing ones, or rely on its autoloader if it has one.
  - New files follow WPCS and WordPress best practice: one class, interface, trait, or enum per file, a file docblock, tabs for indentation, and the `defined( 'ABSPATH' ) || exit;` guard when the plugin's other files use one.
- **The skill gets the same file-creation rule.** It goes in `SKILL.md`'s apply step, and the enum rule in `modernize.md` points to it.
- **Testing:** paste the prompt into Claude Code without the skill, Codex, and Cursor's agent CLI, in copies of `tests/fixtures/skill-plugin` and `skill-theme`, in report and apply modes. Check the results against `EXPECTED-skill.md`, and lint changed or new files with `phpcs --standard=WordPress-Core`. The enum is suggest-only in the fixture (public constants, stored values), so add one internal-only constant group to the plugin fixture, so that an apply run on a PHP 8.1 copy creates an enum file and the file-creation rule gets exercised.
- **Writing:** the README section and prompt text get an em-dash and AI-ism scan as their own pass, then a `sounds-like-me` pass on the README section's own prose. The prompt body is instructions for an agent, so it follows plain, direct wording.

## Calls I made (check these)

- Around 1,500 words is a target, not a limit. Rule coverage matters more than length.
- The README section says the prompt is the third layer, and point to the skill and the CLI for more.
- The `ABSPATH` guard follows the plugin's existing files rather than being forced on every new file.
- The fixture gets an internal-only constant group (a new row in `EXPECTED-skill.md`, group 3 at `Requires PHP` 7.4), and the file-creation test runs on a copy with `Requires PHP` raised to 8.1, so the enum lands in group 2.
- Testing in Codex and Cursor is best effort. If an agent CLI can't run without prompts or login, I note it and move on.

## Left to the builder

- The prompt's exact wording and how it groups the rule list.
- Whether the prompt's fenced block uses four backticks, so code samples inside it can use three.
- The README section's wording.
