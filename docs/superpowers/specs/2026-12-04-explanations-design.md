# Explain each suggestion in the HTML report

## Why

Plugin developers see a suggestion like "Replace switch with match" and want to understand why the change helps before they make it. The report shows the label and the before/after code, but not the reason. Each suggestion should say, in two or three sentences, what the newer way does better, and link to the PHP manual so they can read more. The goal is understanding, not pressure to change everything.

## Goals

- Every suggestion in the HTML report shows a short explanation of why the change helps, and a "PHP manual" link.
- Every rule the tool can run has a readable label, an explanation, and a link. No more generated labels like "Is countable".

## Non-goals

- Explanations or links in the terminal output or the GitHub Action comment. They stay short and scannable (approach A in the conversation).
- Formatting Rector's "after" code in WordPress style.

## Anti-goals

- Explanations that oversell ("always use this") or that read as generated text. These are for developers learning a feature.
- A manual link that 404s.

## Approaches

- **1. Grow each `RuleDescriptions` entry to label, why, and manual URL.** Chosen. It follows the existing pattern, keeps everything about a rule in one place, and one test can check every rule has all three.
- 2. A separate JSON data file. Rejected: a loader and a second place to look, for about 110 short entries in this repo.
- 3. Use Rector's built-in rule descriptions. Rejected: terse ("Change array() to []"), no reason, no php.net links.

## Design

- `RuleDescriptions` holds one entry per rule: label, why (two or three plain sentences), and a php.net URL. `describe()` keeps returning the label, so the text output doesn't change. New methods return the why and the URL.
- Coverage is every rule in the version sets the tool loads (110 today), including the three WPCS-conflicting rules, since `--ignore-wpcs` can bring them back. The generated-label fallback stays only as a safety net for a rule a future Rector adds.
- In the HTML report, each suggestion shows the explanation and a "PHP manual" link under its title, above the before/after code.
- A unit test checks that every rule in the loaded sets has a label, an explanation, and a URL on `https://www.php.net/manual/en/`.
- A second test, in a `network` PHPUnit group that the default run excludes, checks that every manual URL resolves.
- Writing: the explanations are reader-facing prose. They get an em-dash and AI-ism scan as its own pass, then a `sounds-like-me` voice pass, before they're done.
- Order: this builds after the WPCS change (`2026-12-04-wpcs-default-design.md`).

## Calls I made (check these)

- Link target: the manual page for the function or feature. When no single page fits (for example, a deprecation fix), the "new features" or "backward incompatible changes" page of that version's migration guide.
- The explanation repeats on each suggestion, even when the same rule shows up in many files. It's simpler, and someone jumping to one file still sees it.
- Links are plain links that open in the same tab.

## Left to the builder

- The exact shape of each `RuleDescriptions` entry, and the method names.
- The HTML and CSS for the explanation and link.
