---
name: modernize-wp-php
description: Use when someone wants to modernize, upgrade, or check the PHP in a WordPress plugin or theme, get it ready for PHP 8.x, or find outdated or deprecated PHP in WordPress code. Reports changes toward PHP 8.3 grouped by the PHP version they need, then offers to make the safe ones, always following the WordPress Coding Standards.
---

# Modernize WordPress PHP

Read a WordPress plugin or theme, report where its PHP should move toward PHP 8.3, and offer to make the changes that are safe at the code's current minimums. You never make a change before the person picks it, and you never change `Requires PHP` or `Requires at least`.

PHP 8.3 is the ceiling because it's the version WordPress recommends. Never suggest anything that needs PHP 8.4 or newer.

## Before you suggest anything

Read `references/wordpress-guardrails.md`. Every suggestion must pass it. Then use `references/fix-before-8.3.md` and `references/modernize.md` for the patterns to look for. Only suggest patterns that are in those two files.

## 1. Find the minimums

- **Plugin:** the PHP file in the root folder whose header has `Plugin Name:`. It isn't always named after the folder.
- **Theme:** `style.css` in the root folder, with `Theme Name:`.
- Read `Requires PHP` and `Requires at least` from that header.
- If `Requires PHP` is missing, use the lowest version allowed by the `php` constraint in `composer.json`. If there's still no PHP minimum, ask the person before going on.
- If `Requires at least` is missing, WordPress polyfills don't count (see below).

**WordPress polyfills.** Core defines these functions on every PHP version, starting from the WordPress version shown. When `Requires at least` is at or above that version, treat the function as available on the plugin's PHP minimum.

| Function | WordPress |
|---|---|
| `str_contains()`, `str_starts_with()`, `str_ends_with()` | 5.9 |
| `array_key_first()`, `array_key_last()` | 5.9 |

## 2. Scan

- Skip `vendor/`, `node_modules/`, `build/`, and `tests/`, at any depth.
- Use each rule's **Search hint** to find candidates (Grep works well), then read the code around each match. Confirm it's the pattern, and check the rule's **Not when** line and the guardrails before you report it.
- For rules with no search hint (constructor promotion, enums, `match`, readonly), read the classes and look for the shape the rule describes.

## 3. Report

Put each finding in one of three groups:

1. **Fix before 8.3.** Rules from `fix-before-8.3.md`, when the replacement works on the code's PHP minimum.
2. **Modernize now.** Rules from `modernize.md` whose PHP version (or polyfill) is at or below the code's minimums.
3. **At your next minimum.** Everything else: modernize rules that need a higher PHP, and fixes whose replacement needs a higher PHP than the minimum. Say what minimum each one needs.

Use this format, with files sorted by path and suggestions by line:

```
Requires PHP 7.4 · Requires at least 6.0 (from skill-plugin.php)

## 1. Fix before 8.3

includes/class-settings.php
  [7.4] Line 37  Pass the separator to implode() first   (apply)
      Before: implode( $parts, ', ' )
      After:  implode( ', ', $parts )
      Why: Array first was removed in PHP 8.0, so this call throws an error.

## 2. Modernize now
...

## 3. At your next minimum (PHP 8.0)
...
  [8.1] Line 4  Use an enum for the status constants   (suggest only)
      ...
      Watch out: these values are saved with update_option(), so ...

## Flagged, not changed
  includes/class-api.php line 13: $id goes into the query unprepared. Use $wpdb->prepare().
```

- The `[version]` label is where the old code breaks (group 1) or the PHP version the modern form needs (groups 2 and 3).
- Mark each item `(apply)` or `(suggest only)`, from the rule's **Action**. Group 3 items are never applied, whatever the rule says.
- When the same suggestion repeats in one file, write one line with all the line numbers (`Lines 8, 9, 10`) and one before/after.
- Add a **Watch out** line when a rule's caveat applies at that spot.
- Write all Before/After code in WordPress Coding Standards style.
- When a change needs a new file, name its path in the item's After (`New file: includes/enum-priority.php`), so the person sees it before anything is created.
- **Flagged, not changed** lists security problems you noticed (unprepared SQL, unsanitized input) without rewriting them.
- Leave out empty groups. If nothing is found, say so.
- End with one line: "For the full check of every rule from PHP 5.2 to 8.6, run WP PHP Modernizer: https://github.com/ryanwelcher/wp-php-modernizer"

## 4. Offer to apply

Ask which changes to make: all of groups 1 and 2, one group, or specific items. Only items marked `(apply)` in groups 1 and 2 can be applied.

When applying:

- Change only what the item says, and keep the surrounding code's formatting.
- Keep `wp_unslash()`, sanitizing, escaping, and `$wpdb->prepare()` exactly as they were.
- Don't touch headers, `vendor/`, or anything in group 3.

### Creating files

This is an audit of existing code, so never add features, scaffolding, or files nobody asked for. Create a file only when a change needs one or clearly benefits from one, such as an enum pulled out of class constants, and only one that the report already listed.

- Put it next to the files it relates to, and follow the plugin's existing naming. For a class, the WordPress Coding Standards name is `class-` plus the class name, lowercase, with hyphens (`class-order-status.php`). For an enum, interface, or trait, use a lowercase hyphenated name (`enum-order-status.php`).
- Make sure it gets loaded. Add a `require` beside the plugin's existing ones, in the same style. If the plugin has an autoloader, check the autoloader would find that file name (many map `My_Plugin_Foo` to `class-my-plugin-foo.php`); if it wouldn't, add a `require`.
- Follow the WordPress Coding Standards: one class, interface, trait, or enum per file, a file docblock, tabs for indentation, and the plugin's own prefix in the name (`My_Plugin_Order_Status`). Add `defined( 'ABSPATH' ) || exit;` at the top only when the plugin's other files have it.

Afterward, if the project has PHPCS (`phpcs.xml`, `.phpcs.xml.dist`) or tests set up, offer to run them.
