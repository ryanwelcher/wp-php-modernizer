<?php

declare(strict_types=1);

namespace WpPhpModernizer;

/**
 * Rector rules whose suggestions break the WordPress Coding Standards, skipped
 * unless --ignore-wpcs is passed. Quotes are from the PHP coding standards
 * handbook (developer.wordpress.org/coding-standards), last modified October 14, 2026.
 */
final class WpcsConflicts
{
    public const RULES = [
        // "Arrays must be declared using long array syntax."
        'Rector\Php54\Rector\Array_\LongArrayToShortArrayRector',
        // "The short ternary operator must not be used."
        'Rector\Php53\Rector\Ternary\TernaryToElvisRector',
        // Parentheses "must always be used, even when not strictly necessary."
        'Rector\Php84\Rector\MethodCall\NewMethodCallWithoutParenthesesRector',
    ];
}
