# HTML report: design

Approved 2026-12-01. Small change on top of the existing CLI.

## Intent

A plugin author fixing their own code wants to see each change, not only where it is. The text report says what and where. The HTML report adds the before/after code from Rector's diffs.

## Goals

- `wp-php-modernizer <path> --html=<file>` writes a self-contained HTML report. The terminal report still prints as before.
- Header: plugin name (from the main plugin file's `Plugin Name:` header, falling back to the folder name), scan date, recommended PHP version (8.3).
- Summary counts per PHP version.
- One section per file. Each suggestion shows its version badge, description, line numbers, and the before/after diff for that rule in that file.
- Suggestions above the recommended version are marked, with the same note the text report prints.
- Version checkboxes hide or show suggestions by PHP version.
- Files that could not be parsed are listed at the end.
- Works in light and dark mode. No external requests.

## Non-goals

- JSON or Markdown output.
- Editing or applying fixes from the page.

## Approaches

1. **Self-contained HTML file (chosen).** Opens anywhere, works offline, can render diffs with color.
2. **Markdown.** Pasteable into issues, but long diffs read poorly. Not chosen.

## Decisions

- The diff shown for a suggestion is the per-rule diff for that file when Rector produced one, otherwise the file's combined diff. A rule that fires many times shows all its changes in one diff.
- All plugin-derived text (paths, code, plugin name) is HTML-escaped.
- Exit codes are unchanged. An unwritable `--html` path is a usage error (exit 2).

## Left to the builder

- Exact markup and styles.
