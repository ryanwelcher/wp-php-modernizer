# WP PHP Modernizer

Point this at your WordPress plugin and it tells you where newer PHP features would make your code better. Every suggestion is labeled with the PHP version it needs, so you can see what you can use today and what has to wait.

It only reports. It never changes your files.

Right now it checks your code against PHP 8.1 and PHP 8.3.

- **PHP 8.1** gets you constructor property promotion, `match`, `str_contains()`, the nullsafe operator, readonly properties, enums, and more.
- **PHP 8.3** adds typed class constants, readonly classes, `json_validate()`, and a few others.

It only looks at features from PHP 8.0 on, so you won't get older style suggestions like switching `array()` to `[]`.

You'll usually see fewer 8.3 suggestions. PHP 8.2 and 8.3 didn't add as much new syntax as 8.0 and 8.1 did.

Under the hood it runs [Rector](https://getrector.com) in dry-run mode with the WordPress stubs loaded, so Rector knows about core classes like `WP_Widget`. That means it won't suggest changing a method signature that has to match core.

## Example

```
includes/class-constants.php
  [8.3] Line 4  Add types to class constants

includes/class-settings.php
  [8.1] Line 4  Use constructor property promotion
  [8.1] Line 4  Make property readonly
  [8.1] Line 13  Replace switch with match

sample-plugin.php
  [8.1] Line 8  Use str_contains()

Summary: 5 suggestions (4 need PHP 8.1, 1 need PHP 8.3)
```

## Run it locally

You need PHP 8.1 or newer and Composer.

```bash
composer global require ryanwelcher/wp-php-modernizer
wp-php-modernizer path/to/your-plugin
```

If you leave off the path, it checks the current folder.

- Your plugin's `build/` and `tests/` folders are skipped, along with any `vendor/` or `node_modules/` folder.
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

## Development

```bash
composer install
vendor/bin/phpunit
```

The tests run against the sample plugin in `tests/fixtures/sample-plugin`.
