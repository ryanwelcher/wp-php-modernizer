# A Claude skill that pushes WordPress code toward modern PHP

## Why

WP PHP Modernizer is the deepest way to find where a plugin could use newer PHP: Rector, every rule from 5.2 to 8.6, a CLI, an HTML report, and a GitHub Action. Some people feel it gives more than they need. They want direction, not a toolchain.

This skill is the second of three ways in:

1. **WP PHP Modernizer** (exists): the full, Rector-backed check.
2. **This skill:** no installs. Claude reads the code itself, recommends changes that move it toward modern PHP, and offers to make them.
3. **A prompt** anyone can paste into any agent (later, separate piece of work; it will likely be a condensed version of this skill).

The target is PHP 8.3, the version WordPress recommends. The aim is to get people there first and push beyond it later.

## Goals

- Someone installs the skill and asks Claude to modernize a WordPress plugin or theme. Claude reports what it found, labeled by PHP version, then offers to make the changes that fit the code's current minimum PHP.
- Every suggestion follows the WordPress Coding Standards, with no way to turn that off.
- Every suggestion carries the WordPress-specific caveat that applies to it (hooks, stored data, core parent classes, input and SQL, public API), and Claude skips or downgrades a suggestion where a caveat clearly applies.
- It pushes toward enums where magic strings or constant groups stand in for them, with the caveats that come with that.
- It installs from this repo as a Claude Code plugin, and the skill folder also works copied on its own.

## Non-goals

- Anything that needs PHP above 8.3.
- An `--ignore-wpcs` equivalent. The skill always follows WPCS.
- Covering all 147 rules. The skill carries the patterns that matter in WordPress code and points to the full tool for the rest.
- Running PHP, Composer, or Rector. The skill must work with nothing installed.
- The paste-anywhere prompt (layer 3).
- Changes to the CLI, the HTML report, or the GitHub Action.

## Anti-goals

- Suggesting or writing code that violates WPCS (short arrays `[]`, short ternary `?:`, `new` without parentheses, missing spaces inside parentheses, non-Yoda comparisons).
- Breaking a hook: turning a named or `array( $this, 'method' )` callback into a closure or `foo(...)`, or making a hook callback non-public.
- Silently changing a plugin's public surface (public constants, public properties, method signatures that other plugins or core rely on).
- Changing `Requires PHP` or `Requires at least` on its own.
- Making changes before the person says which ones.
- Explanations that oversell ("always use this") or read as generated text.

## Approaches

**How the skill finds patterns**

- **Claude spots the patterns itself, guided by a rule reference.** Chosen. No installs, works anywhere.
- Wrap the CLI and work from its report. Rejected: needs PHP 8.1+ and Composer, which is the weight this layer exists to avoid.

**What the skill produces**

- **A report, then an offer to apply the changes that fit the plugin's minimum.** Chosen. Applying is what a skill can do that the CLI can't.
- Report only. Rejected: same as the CLI, leaves all edits to the person.
- Apply changes directly. Rejected: too much for "direction."

**Packaging**

- **A. In this repo, as a Claude Code plugin.** Chosen. The three layers live together and stay consistent, and the skill's rules sit next to `RuleDescriptions.php`.
- B. A separate repo for the skill. Rejected: two repos to keep in sync, and the rules drift from the tool.
- C. A plain folder to copy. Not a separate choice: the skill folder is self-contained, so copying it works under A anyway.

**Keeping the skill in step with the CLI**

- **No sync test for now.** Chosen. The "why" text is copied from `RuleDescriptions.php` once, and the reference files stay plain prose. Simpler, and the CLI's test suite doesn't change. A test can come later if drift becomes a real problem.
- A PHPUnit test that checks each skill rule's Rector rule name and PHP version against `RuleDescriptions.php` and `RuleVersions.php`. Rejected for now: it needs a machine-readable field in every rule and grows the CLI's test suite to cover the skill.

## Design

### Layout

As built, the plugin lives in its own `plugin/` folder rather than at the repo root. With the repo root as the plugin, Claude Code would also put the PHP CLI in `bin/` on the PATH, and claude.ai refuses plugins with files in `bin/`. The skill is named `modernize-wp-php`.

- `plugin/skills/modernize-wp-php/SKILL.md`: the workflow below. Kept short, since it is always loaded when the skill runs.
- `plugin/skills/modernize-wp-php/references/fix-before-8.3.md`: the "fix before 8.3" rules.
- `plugin/skills/modernize-wp-php/references/modernize.md`: the "modernize" rules.
- `plugin/skills/modernize-wp-php/references/wordpress-guardrails.md`: the guardrails that apply to every rule (below), so each rule entry only adds what is specific to it.
- The plugin manifest at `plugin/.claude-plugin/plugin.json`, and a marketplace file at `.claude-plugin/marketplace.json` in the repo root that points to `./plugin`, so the repo installs with `/plugin install wp-php-modernizer --marketplace ryanwelcher/wp-php-modernizer`.
- `.gitattributes` with `export-ignore` for `/plugin` and `/.claude-plugin`, so Composer installs of the CLI don't ship them.
- A README section: what the skill is, how it differs from the CLI, how to install it, how to copy the folder instead.

### Workflow (what `SKILL.md` tells Claude to do)

1. **Find the minimums.** Read `Requires PHP` and `Requires at least` from the main plugin file header, or from `style.css` for a theme. If `Requires PHP` is missing, fall back to the `php` constraint in `composer.json`. If there is still no PHP minimum, ask.
2. **Scan.** Skip `vendor/`, `node_modules/`, `build/`, and `tests/`, the same folders the CLI skips. Use each rule's search hint to find candidates, then read the code around each one to confirm it and check the caveats.
3. **Report**, in three groups:
   1. **Fix before 8.3.** Code that errors, warns, or is deprecated by 8.3. Labeled with the PHP version where it breaks.
   2. **Modernize now.** Patterns whose modern version works at the plugin's current minimums. Labeled with the PHP version that introduced the feature.
   3. **At your next minimum.** Patterns whose modern version needs a higher PHP (or WordPress) than the plugin requires. Shown so people see what raising the minimum gets them.
   Each suggestion shows file and line, the before and after (in WPCS style), a sentence on why it helps, and the caveat that applies at that spot. Repeats of the same suggestion in one file collapse to one line with the line numbers listed, like the CLI. The report ends by pointing to WP PHP Modernizer for the full check.
4. **Offer to apply** groups 1 and 2: all of them, one group, or specific items. Group 3 and suggestion-only rules are never applied. After editing, if the project has PHPCS or tests set up, offer to run them.

### Version rules

- A polyfilled function counts as available when `Requires at least` is at or above the WordPress version that added the polyfill. Today that means `str_contains()`, `str_starts_with()`, and `str_ends_with()` from WordPress 5.9 (checked against `wp-includes/compat.php` in WordPress 7.1).
- If `Requires at least` is missing, polyfills don't count, and those functions need PHP 8.0.

### Rule entry

Each rule in the reference files has:

- **Pattern:** what the old code looks like.
- **Search hint:** a string or regex that finds candidates, where one exists (`each(`, `create_function`, `dirname( __FILE__`). Structural rules (constructor promotion, enums) say what to look for instead.
- **Modern version:** the replacement, written in WPCS style.
- **PHP version** (and the WordPress version where core polyfills it). For "fix before 8.3" rules this is two values: the version where the old code breaks, and the version the replacement needs. When the replacement needs a newer PHP than the plugin's minimum (for example, typing a handler as `Throwable` needs 7.0, and a plugin may still say 5.6), the item moves to group 3 and isn't applied, unless a fix that works on every version exists. For a handler typed `Exception` below 7.0, dropping the type goes in group 1 and `Throwable` goes in group 3 (changed after the final review).
- **Why:** one or two plain sentences.
- **When to use it.**
- **When not to,** or what to do at the edges.
- **Apply or suggest only.**

Where a rule matches one in `RuleDescriptions.php`, its "why" starts from that entry's text.

### Guardrails (apply to every rule)

- **WPCS:** never suggest short arrays, the short ternary, or `new` without parentheses. All code the skill writes uses `array()`, spaces inside parentheses, and Yoda conditions.
- **Hooks:** never turn a named or `array( $this, 'method' )` callback into a closure or `foo(...)`. Closures already passed to hooks can become arrow functions. Hook callbacks stay `public`.
- **Input and SQL:** keep `wp_unslash()`, sanitizing, and `$wpdb->prepare()` intact. Flag unsafe code (unprepared queries, unsanitized input) instead of rewriting it.
- **Core parent classes** (`WP_Widget`, `WP_REST_Controller`, `WP_List_Table`, and others): match core's method signatures, and never promote, type, or make readonly a property core declares.
- **Public surface:** public constants, public properties, and public method signatures may be used by other plugins. Changes to them are suggest-only, with the reason.
- **Return values:** many WordPress functions return `false` or `WP_Error`, not `null`. Only suggest `?->` where the value can really be `null`.

### Rules: fix before 8.3

All apply-able unless noted.

- Removed functions: `each()`; `create_function()` → closure; `ereg*()`/`split()` → `preg_*()`; `call_user_method()` → `call_user_func()`; `money_format()` → `number_format()` (note the lost currency symbol); `hebrevc()`; `restore_include_path()`; `utf8_encode()`/`utf8_decode()` → `mb_convert_encoding()` (suggest only unless the plugin already relies on mbstring); Reflection `export()`; `$HTTP_*_VARS` → superglobals; `preg_replace()` `/e` → `preg_replace_callback()`; `FILTER_SANITIZE_MAGIC_QUOTES` → `addslashes()`.
- Removed or changed syntax: PHP 4 constructors → `__construct()`, including `parent::WP_Widget()` and `$this->WP_Widget()` → `parent::__construct()`; `{}` offsets; unparenthesized nested ternaries; `"${var}"` → `"{$var}"`; `(real)` and `(unset)` casts; call-time `&`; `break 0`/`continue 0`; `break` outside a loop; empty `list()` and `list()` on a string; a second `default`; `$$foo->bar` braces; a heredoc marker inside its own text.
- Changed function calls: `implode()` argument order; `parse_str()` without a result (suggest `wp_parse_str()`); `assert()` with a string; `get_class()` with null or no arguments; `array_key_exists()` on objects; `mktime()` with no arguments; `preg_split()` null limit; `mb_strrpos()` encoding position; case-insensitive `define()` and case-mismatched constants; non-string needles; `ldap_connect()` with a port; nonstandard `version_compare()` operators; extra arguments to built-in functions; `FilesystemIterator` without `SKIP_DOTS`.
- Class and signature rules: optional before required parameters; `parent::` with no parent; child signatures that don't match the parent (match core's, never change it); `final private`; non-static `__set_state()`; exception handler typed `Exception` → `Throwable`.
- Other runtime errors: `$x[] =` on a string; math on non-numeric strings; `continue` in a switch; an unescaped `-` in a regex character class.

### Rules: modernize

- `dirname( __FILE__ )` → `__DIR__` (5.3). Never touch `plugin_dir_path()` or `plugin_dir_url()`.
- `__CLASS__` → `self::class`; `get_called_class()` → `static::class`; class name strings → `Foo::class` (5.5). In a namespace, add the leading `\`. Leave hook names and `class_exists()` checks for optional plugins as strings.
- `var` → `public`; missing method visibility → `public`.
- `isset()` ternary → `??` (7.0). Keep `wp_unslash()` and sanitizing around request input.
- if/else in sort callbacks → `<=>` (7.0).
- Duplicate catch blocks → multi-catch (7.1).
- `reset()`+`key()`, `array_keys()[0]` → `array_key_first()`/`array_key_last()` (7.3).
- `if ( ! isset() )` assignment → `??=` (7.4).
- One-expression closures → arrow functions (7.4).
- `strpos() !== false` and friends → `str_contains()`, `str_starts_with()`, `str_ends_with()` (8.0, or WordPress 5.9).
- `switch` → `match` (8.0), only when every branch returns or assigns and there is a `default`.
- Constructor property promotion (8.0). Skip properties a core parent declares.
- Null-check ternary → `?->` (8.0), only where the value can be `null`.
- First-class callables `foo(...)` (8.1). Never for anything that can be unhooked; fine in `array_map()`, `usort()`, and the like.
- `readonly` properties (8.1), only private or protected properties set in the constructor and never written after.
- Enums (8.1), from groups of related constants or magic strings repeated across the plugin. Apply when the values stay inside the plugin; where they go into options, meta, hooks, or REST, convert at the edge with `->value` going out and `tryFrom()` coming in. Public constants are suggest only.
- Typed class constants (8.3). Skip constants a child class or add-on might override with another type.

### Out of the skill

`$object::class`, `get_debug_type()`, `is_iterable()`, `is_countable()`, `[]` destructuring, `**`, `dirname()` levels, `random_int()` (WordPress has `wp_rand()`), the `setcookie()` options array, `never`, readonly classes, `json_validate()`, the unused catch variable, `Stringable`, dynamic class constant fetch, `define()` name strings, nullable property defaults, `get_headers()` with `true`, `setAccessible()`, and everything above 8.3. The full tool still covers these.

### Writing

The "why" text, caveats, and README section are reader-facing prose. They get an em-dash and AI-ism scan as its own pass, then a `sounds-like-me` voice pass, before they're done.

## Calls I made (check these)

- The report goes in the conversation, not a file.
- Search hints in each rule, so Claude finds candidates reliably on a big codebase instead of reading every file end to end.
- Three reference files (fix, modernize, guardrails) rather than one, so Claude loads only what it needs and the guardrails aren't repeated in every rule.
- `utf8_encode()` replacements are suggest-only unless the plugin already uses mbstring, since hosts don't always have it.
- Without `Requires at least`, polyfills don't count.
- `tests/` is skipped, matching the CLI.
- A "fix before 8.3" item whose replacement needs a newer PHP than the plugin's minimum moves to group 3 instead of being applied.

## Left to the builder

- The skill's name and its trigger description.
- The exact plugin manifest and marketplace format, following the current Claude Code plugin docs.
- The wording of `SKILL.md` and the rule entries, within the shape above.
- How to check the skill works, for example running it against `tests/fixtures/sample-plugin` (adding fixtures for "fix before 8.3" patterns and WordPress caveats) and comparing with the CLI's output where the rules overlap.
