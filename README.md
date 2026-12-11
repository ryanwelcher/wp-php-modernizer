# WP PHP Modernizer

Point this at your WordPress plugin and it tells you where newer PHP features would make your code better. Every suggestion is labeled with the PHP version it needs, so you can see what you can use today and what has to wait.

It only reports. It never changes your files. If you'd rather have Claude read your code and make the changes with you, see [Use it as a Claude skill](#use-it-as-a-claude-skill).

It looks for anything that newer PHP has a better way to write, all the way from PHP 5.2 up to 8.6, the latest release. So you'll see old stuff like a long `isset()` ternary that could just be `??`, or a closure that could be an arrow function. You'll also see newer things like constructor property promotion, `match`, `str_contains()`, readonly properties, and typed class constants.

The label on each suggestion is the PHP version that introduced the feature. If your plugin requires PHP 7.4, anything labeled 7.4 or lower is something you can use today.

WordPress recommends PHP 8.3, so anything that needs 8.4 or newer gets marked `(above recommended)`, with a note under the summary. Those are fine to use if your plugin already requires that version. Most plugins don't yet.

When the same suggestion shows up a bunch of times in one file, you get one line with the line numbers listed, so a file full of `isset()` ternaries doesn't bury everything else.

Under the hood it runs [Rector](https://getrector.com) in dry-run mode with the WordPress stubs loaded, so Rector knows about core classes like `WP_Widget`. That means it won't suggest changing a method signature that has to match core.

## Example

```
includes/class-constants.php
  [8.3] Line 4  Add types to class constants

includes/class-hooks.php
  [8.1] Line 10  Use first-class callable syntax

includes/class-legacy-syntax.php
  [7.4] Line 6  Use an arrow function
  [7.0] Line 7  Use the ?? operator

includes/class-settings.php
  [8.0] Line 4  Use constructor property promotion
  [8.1] Line 4  Make property readonly
  [8.0] Line 13  Replace switch with match

includes/newest-php.php
  [8.4] Line 5  Use array_find()  (above recommended)
  [8.5] Line 17  Use array_first() or array_last()  (above recommended)
  [8.6] Line 21  Use clamp()  (above recommended)

sample-plugin.php
  [8.0] Line 8  Use str_contains()

Summary: 11 suggestions (1 needs PHP 7.0, 1 needs PHP 7.4, 3 need PHP 8.0, 2 need PHP 8.1, 1 needs PHP 8.3, 1 needs PHP 8.4, 1 needs PHP 8.5, 1 needs PHP 8.6)

3 suggestions are marked (above recommended). They need a newer PHP than 8.3, the version WordPress recommends, so only use them if your plugin requires that version.
```

## Run it locally

You need PHP 8.1 or newer and Composer.

It isn't on Packagist yet, so point Composer at this repo first, then install it:

```bash
composer global config repositories.wp-php-modernizer vcs https://github.com/ryanwelcher/wp-php-modernizer
composer global require ryanwelcher/wp-php-modernizer:dev-trunk
wp-php-modernizer path/to/your-plugin
```

If you leave off the path, it checks the current folder.

### WordPress Coding Standards

It follows the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/) by default, so it never suggests syntax the standards forbid. That means you won't see these three, even though newer PHP allows them:

- Short array syntax `[]` (PHP 5.4). WordPress wants `array()`.
- The short ternary `?:` (PHP 5.3).
- `new` without parentheses, like `new Foo()->bar()` (PHP 8.4).

If your plugin doesn't follow the WordPress Coding Standards, add `--ignore-wpcs` to get them back:

```bash
wp-php-modernizer path/to/your-plugin --ignore-wpcs
```

Add `--html` if you also want a page you can open in your browser:

```bash
wp-php-modernizer path/to/your-plugin --html=report.html
```

The page shows the before and after code for every suggestion, along with a couple of sentences on why the change helps and a link to the PHP manual if you want to read more. You can uncheck a PHP version to hide its suggestions, so if your plugin still supports 7.4, you can hide everything above that and work through what's left.

- Your plugin's `build/` and `tests/` folders are skipped, along with any `vendor/` or `node_modules/` folder.
- It won't suggest `foo(...)` for a callback you pass to `add_action()` or `add_filter()`. Every `(...)` makes a new closure, so nobody could unhook it with `remove_action()` anymore.
- If a file can't be parsed, it shows up at the bottom as `Could not analyze: <file>` and the rest of the report still runs.
- The exit code is `0` whenever you get a report, because it's giving you suggestions and nothing here should fail your build. You get `2` if the path doesn't exist or Rector can't run.

## Use it as a GitHub Action

Add this to `.github/workflows/modern-php.yml` in your plugin repo:

```yaml
name: Modern PHP suggestions

on: pull_request

permissions:
  contents: read
  pull-requests: write

jobs:
  modernize:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: ryanwelcher/wp-php-modernizer@trunk
```

Every pull request gets one comment with the report. When you push more commits, the action updates that comment instead of posting a new one.

Pull requests from forks don't get a comment, because GitHub only gives them a read-only token. The report is still in the job log.

| Input | Default | What it does |
| --- | --- | --- |
| `path` | `.` | Where your plugin lives in the repo |
| `php-version` | `8.3` | The PHP version used to run the tool |
| `comment` | `true` | Set to `false` to skip the pull request comment |

The report is also available as the `report` output if you want to do something else with it.

## Use it as a Claude skill

If you don't want to install PHP tools, there's a Claude Code skill that does a lighter version of the same check. Claude reads your code itself, so there's nothing else to set up.

It works a little differently from the CLI:

- It stops at PHP 8.3, the version WordPress recommends.
- It always follows the WordPress Coding Standards. There's no `--ignore-wpcs`.
- It checks the most common patterns in WordPress code, not every rule. That includes code that breaks on newer PHP, like `each()`, `create_function()`, and old widget constructors.
- It reads `Requires PHP` and `Requires at least` from your plugin or theme header, and splits the report into what to fix, what you can use today, and what you'd get by raising your minimum.
- After the report, it offers to make the changes that are safe at your current minimum. It never touches your headers.

The skill is called `modernize-wp-php`. Install it in Claude Code:

```
/plugin install wp-php-modernizer --marketplace ryanwelcher/wp-php-modernizer
```

Or from your terminal:

```bash
claude plugin install wp-php-modernizer --marketplace ryanwelcher/wp-php-modernizer
```

That installs it for you in every project. Add `--scope project` to install it for one repo instead. It goes into that project's settings, so everyone working on the repo gets it.

On older versions of Claude Code, add the marketplace first:

```
/plugin marketplace add ryanwelcher/wp-php-modernizer
/plugin install wp-php-modernizer@wp-php-modernizer
```

Then open your plugin or theme and ask something like "Modernize the PHP in this plugin." You can also run it directly with `/modernize-wp-php`.

If you'd rather not install a plugin, copy the `plugin/skills/modernize-wp-php/` folder into `~/.claude/skills/`, or into your project's `.claude/skills/` folder.

Use the CLI or the GitHub Action instead when you want every rule from PHP 5.2 to 8.6, a check on every pull request, or the HTML report.

## Use it with any AI agent

If you use Cursor, Copilot, Codex, or another coding agent, you can paste this prompt in and get the same audit the Claude skill does. It's the same rules, squeezed into one prompt, so there's nothing to install.

It needs an agent that has your plugin or theme open, because it reads your files to find the headers and the code. It audits the code you already have. It won't build new features, and it only creates a file when a change needs one, like moving a group of constants into an enum.

Open your plugin or theme folder in your agent, copy the prompt, and paste it in. You get the report first, and nothing changes until you pick what to apply.

<details>
<summary>Show the prompt</summary>

````text
Audit the PHP in this existing WordPress plugin or theme and help me move it toward PHP 8.3, the version WordPress recommends. Report first, then offer to make the changes. This is an audit of code that already exists: don't add features, scaffolding, or files nobody asked for. Never suggest anything that needs PHP 8.4 or newer, and never change the Requires PHP or Requires at least headers.

FIND THE MINIMUMS
- Plugin: the PHP file in the root folder with a "Plugin Name:" header (it isn't always named after the folder). Theme: style.css with "Theme Name:".
- Read Requires PHP and Requires at least from that header. If Requires PHP is missing, use the lowest PHP allowed by composer.json. If there's still no PHP minimum, ask me.
- WordPress polyfills count as available when Requires at least is at or above the version shown: str_contains(), str_starts_with(), str_ends_with(), array_key_first(), array_key_last() from WordPress 5.9. Without Requires at least, polyfills don't count.
- Skip vendor/, node_modules/, build/ and tests/ at any depth.

GROUPS
1. Fix before 8.3: code that errors, warns, or is deprecated by 8.3 (list A). Label it with the version where it first breaks.
2. Modernize now: newer syntax (list B) that works at the code's minimums. Label it with the version it needs.
3. At your next minimum: list B items that need a higher minimum, and list A fixes whose replacement needs a higher PHP than the minimum. Say which minimum each needs. Never apply these.
If a list A fix and a list B change hit the same code, report only the fix. Only suggest patterns from lists A and B.

GUARDRAILS (every suggestion and every edit)
- WordPress Coding Standards: never suggest short array syntax [], the short ternary ?:, or new without parentheses. All code uses array(), spaces inside parentheses, Yoda conditions, and tabs.
- Hooks: never turn a named callback ('my_function') or array callback (array( $this, 'method' )) passed to a hook into a closure or foo(...), because then it can't be removed with remove_action() or remove_filter(). A closure already passed to a hook can become an arrow function. Hook callback methods stay public.
- Input and SQL: keep wp_unslash(), sanitizing, escaping and $wpdb->prepare() exactly as they are. List unprepared queries or unsanitized input under "Flagged, not changed" and don't rewrite them. A list A fix inside a prepare() string, like ${var}, is still applied.
- Core parent classes (WP_Widget, WP_REST_Controller, WP_List_Table and others): match core's method signatures. Never promote, type, or make readonly a property core declares, like $namespace or $id_base.
- Public surface: other plugins may use public constants, public properties and public method signatures. Changes to them are suggest only, with the reason. List A fixes are the exception: that code already breaks, so they're still applied.
- Return values: get_user_by(), get_term(), get_option(), wp_remote_get() and many others return false or WP_Error, not null. Only suggest ?-> where null is the real failure value, as with get_post().

LIST A: FIX BEFORE 8.3 (breaks in → replacement needs, "any" if it works everywhere)
- each() → foreach; use key()/current()/next() only when the loop relies on the array's internal pointer (7.2 → any)
- create_function() → a closure with the same behavior; suggest only if the code string is built from variables (7.2 → 5.3)
- ereg(), eregi(), ereg_replace(), eregi_replace(), split(), spliti() → preg_* with delimiters (5.3 → any)
- call_user_method() → call_user_func( array( $obj, 'method' ) ) (5.3 → any)
- money_format() → number_format(); say it loses the currency symbol (7.4 → any)
- hebrevc() → nl2br( hebrev() ); restore_include_path() → ini_restore( 'include_path' ); Reflection export() → cast the Reflection object (7.4 → any)
- utf8_encode()/utf8_decode() → mb_convert_encoding(); suggest only unless the code already uses mb_ functions (8.2 → any)
- $HTTP_*_VARS → $_GET, $_POST, $_SERVER, $_COOKIE, keeping wp_unslash() and sanitizing (5.3 → any)
- preg_replace() with the /e modifier → preg_replace_callback(); suggest only if the replacement code is built from variables (5.5 → 5.3)
- FILTER_SANITIZE_MAGIC_QUOTES → addslashes() (7.4 → any); mktime() with no arguments → time() (7.0 → any)
- PHP 4 constructor (method named after the class) → public function __construct(), and parent::WP_Widget() or $this->WP_Widget() → parent::__construct(). Only in a class that isn't namespaced and has no __construct(). If other code calls the old method by name, keep a method with that name that calls $this->__construct() (7.0 → any)
- $str{0} or $arr{$key} offsets → $str[0], $arr[ $key ] (7.4 → any)
- Unparenthesized nested ternary → add parentheses that keep the old left-to-right meaning (7.4 → any)
- "${var}" in any double-quoted string, including SQL strings passed to $wpdb->prepare() → "{$var}". Apply it: only the interpolation changes, and the prepare() call and its placeholders stay (8.2 → any)
- (unset) → null (7.2 → any); (real) → (float) (7.4 → any)
- Call-time &$var → remove the & when the function's definition takes a reference; skip foreach, use() and array() references (5.4 → any)
- break 0/continue 0 → break/continue (5.4 → any); break outside a loop → return (7.0 → any)
- Empty list() or list() on a string → add a variable, or list() = str_split() (7.0 → any)
- A second default in a switch → keep the last one (7.0 → any)
- $$name['key'] → ${$name['key']}; $obj->$prop['key'] → $obj->{$prop['key']} (7.0 → any)
- A heredoc marker that appears inside its own text → rename the marker (7.3 → any)
- continue directly in a switch → break; mention continue 2 only as a suggestion (7.3 → any)
- implode( $array, $sep ) → implode( $sep, $array ) (7.4 → any)
- parse_str() with no result → wp_parse_str( $query, $args ), and update the code that reads the variables it created to use $args; suggest only if you can't find them all (7.2 → any)
- assert() with a string → a real expression (7.2 → any)
- get_class( null ) → a null check; get_class() and get_parent_class() with no arguments → self::class, parent::class (null check 7.2 → any; no arguments 8.3 → 5.5)
- array_key_exists() on an object → property_exists(); suggest only if the value could be an array (7.4 → any)
- preg_split() null limit → -1 (8.1 → any); mb_strrpos() encoding third → offset third, encoding fourth (7.4 → any)
- define() with the case-insensitive flag, and constants used in the wrong case → drop the flag, match the case (7.3 → any)
- A number as a strpos()-style needle → a string (7.3 → any)
- ldap_connect( $host, $port ) → one URI (8.3 → any); version_compare() with operators like 'gte' → a standard one (8.1 → any)
- Extra arguments to PHP built-in functions → remove them (8.0 → any)
- FilesystemIterator with flags but no SKIP_DOTS → add it (8.2 → any)
- Math on non-numeric strings → a number or cast (7.1 → any); $x = ''; $x[] = … → start with array() (7.1 → any)
- An ambiguous - in a regex character class → \- or move it to the end (7.3 → any)
- Optional parameter before a required one → give the later one a default; don't reorder (8.0 → any)
- parent:: in a class with no parent → remove it, unless it's inside a trait (7.4 → any)
- Child method signature that doesn't match its parent → match the parent, never change the parent (8.0 → any)
- final private function → private function, except private constructors (8.0 → any)
- Non-static __set_state() → static; suggest only if the body uses $this (8.0 → any)
- Exception handler typed Exception → Throwable at Requires PHP 7.0+. Below 7.0, drop the type instead (group 1) when the body only uses methods Exception and Error share, and list Throwable in group 3 (7.0 → 7.0, or any for dropping the type)

LIST B: MODERNIZE (version needed)
- var → public (5.2); a method with no visibility → public (5.3)
- dirname( __FILE__ ) → __DIR__; never touch plugin_dir_path(), plugin_dir_url() or plugin_basename() (5.3)
- __CLASS__ → self::class, only inside a class or trait; get_called_class() → static::class (5.5)
- A class name in a string → Foo::class, only for classes this code declares; add a leading \ in namespaces; leave class_exists() checks for other plugins alone (5.5)
- isset( $x ) ? $x : $d → $x ?? $d; with sanitizing, move ?? inside it: sanitize_text_field( wp_unslash( $_GET['k'] ?? 'default' ) ) (7.0)
- if/else returning -1/0/1 in a sort callback → <=>, but keep strcmp() (7.0)
- Identical catch blocks → catch ( A | B $e ) (7.1)
- reset()+key(), end()+key(), array_keys()[0] → array_key_first()/array_key_last() (7.3, or WP 5.9)
- if ( ! isset( $x ) ) $x = … → $x ??= …, not on $_GET or $_POST (7.4)
- A closure that only returns one expression → fn ( $x ) => …; skip closures that change a use ( &$var ) (7.4)
- strpos() !== false, 0 === strpos(), substr()+strlen() checks → str_contains(), str_starts_with(), str_ends_with(); leave stripos() (8.0, or WP 5.9)
- switch → match, only when every case returns or assigns and there's a default (8.0)
- Constructor that only copies parameters to properties → constructor promotion, not for properties a core parent declares (8.0)
- $x ? $x->y : null → $x?->y, only where the value is an object or null and the fallback is null (8.0)
- 'func' or array( $this, 'm' ) passed to array_map(), usort() and similar → func(...); never for hooks or shortcodes (8.1)
- Private property (or any property in a final class) set only in the constructor → readonly with a type; protected properties in non-final classes are suggest only (8.1)
- Groups of related constants, or the same magic strings repeated across files → a backed enum. Apply when the values stay inside the plugin. Where values are stored (options, meta), shared through hooks or REST, or the constants are public, suggest only, and convert at the edges with ->value going out and ::tryFrom() coming in (8.1)
- Untyped class constants → const int X; apply for private constants and final classes, suggest only otherwise (8.3)

CREATING FILES
Create a file only when a change needs one or clearly benefits from one, such as an enum, and only if the report already named its path. Put it next to related files and follow the plugin's naming: class- plus the class name, lowercase with hyphens, for a class (class-order-status.php); a lowercase hyphenated name for an enum, interface or trait (enum-order-status.php). Use the plugin's prefix in the name. Make sure it gets loaded, with a require beside the existing ones. If the plugin has an autoloader, check the autoloader would find that file name; if it wouldn't, add a require. One structure per file, a file docblock, tabs, and defined( 'ABSPATH' ) || exit; only if the plugin's other files have it.

REPORT
Start with one line: Requires PHP X · Requires at least Y (from <file>). Then headings for groups 1, 2 and 3, files sorted by path. For each item:
  [version] Line N  What to change   (apply) or (suggest only)
      Before: …
      After: …   (write "New file: <path>" when it creates one)
      Why: one sentence.
      Watch out: the caveat, when one applies here.
Every group 3 item is marked (suggest only). Collapse repeats in one file into one item with all the line numbers. Then "Flagged, not changed" for security problems. Leave out empty groups. End with: "For the full check of every rule from PHP 5.2 to 8.6, run WP PHP Modernizer: https://github.com/ryanwelcher/wp-php-modernizer"

APPLYING
After the report, ask which changes to make: all of groups 1 and 2, one group, or specific items. Only (apply) items in groups 1 and 2 can be applied. Change only what each item says, keep the surrounding formatting, and don't touch headers, vendor/ or group 3. Afterward, if the project has PHPCS or tests set up, offer to run them.

Start by finding the minimums, then give me the report. Don't change anything until I pick.
````

</details>

The Claude skill has more detail behind each rule, so if you're on Claude Code, use the skill. For every rule from PHP 5.2 to 8.6, use the CLI.

## Development

```bash
composer install
vendor/bin/phpunit
```

The tests run against the sample plugin in `tests/fixtures/sample-plugin`.

The skill lives in `plugin/skills/modernize-wp-php/`. To test it, copy `tests/fixtures/skill-plugin` or `tests/fixtures/skill-theme` to a temporary folder, then run Claude there with the plugin loaded from your checkout:

```bash
claude -p "Use the modernize-wp-php skill on this plugin. Report only, change nothing." --plugin-dir path/to/wp-php-modernizer/plugin
```

Compare the report with `tests/fixtures/EXPECTED-skill.md`. To test applying changes, put the copy under git first, ask Claude to apply every change it would offer, and check the diff against the "After applying" list in the same file. Always work on a copy, so the fixtures stay unchanged.
