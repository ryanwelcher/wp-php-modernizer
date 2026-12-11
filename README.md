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

```bash
composer global require ryanwelcher/wp-php-modernizer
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
