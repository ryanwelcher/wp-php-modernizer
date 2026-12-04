<?php

declare(strict_types=1);

namespace WpPhpModernizer;

/**
 * What each Rector rule suggests, in words a plugin developer can act on: a short label
 * for every report, and for the HTML report a few sentences on why the change helps
 * plus a link to the PHP manual.
 */
final class RuleDescriptions
{
    private const MANUAL = 'https://www.php.net/manual/en/';

    /** @var array<string, array{label: string, why?: string, url?: string}> Keyed by the rule's short class name. */
    private const RULES = [
        // PHP 5.x and 7.x
        'LongArrayToShortArrayRector' => ['label' => 'Use short array syntax []'],
        'TernaryToNullCoalescingRector' => ['label' => 'Use the ?? operator'],
        'IfIssetToCoalescingRector' => ['label' => 'Use the ?? operator'],
        'ListToArrayDestructRector' => ['label' => 'Use [] destructuring instead of list()'],
        'NullCoalescingOperatorRector' => ['label' => 'Use the ??= operator'],
        'ClosureToArrowFunctionRector' => ['label' => 'Use an arrow function'],

        // PHP 8.0
        'ArgumentAdderRector' => [
            'label' => 'Add the argument the call now needs',
            'why' => 'The method this code calls changed and now expects another argument. Passing it keeps the call working the same way on newer versions.',
            'url' => self::MANUAL . 'migration80.incompatible.php',
        ],
        'OptionalParametersAfterRequiredRector' => [
            'label' => 'Put optional parameters after required ones',
            'why' => 'A parameter with a default value followed by a required one can never actually use its default. PHP 8.0 deprecates that order, so giving the later parameter a default too clears the warning.',
            'url' => self::MANUAL . 'migration80.deprecated.php',
        ],
        'RemoveParentCallWithoutParentRector' => [
            'label' => 'Remove the parent:: call with no parent',
            'why' => "This class doesn't extend anything, so there's no parent method to call. PHP 8.0 treats that as an error, and the call wasn't doing anything anyway.",
            'url' => self::MANUAL . 'migration80.incompatible.php',
        ],
        'RemoveUnusedVariableInCatchRector' => [
            'label' => 'Drop the unused catch variable',
            'why' => "Since PHP 8.0 you can catch an exception without naming a variable for it. If you never use the exception, leaving the variable out tells the next person reading the code that you meant to ignore it.",
            'url' => self::MANUAL . 'language.exceptions.php',
        ],
        'ClassPropertyAssignToConstructorPromotionRector' => [
            'label' => 'Use constructor property promotion',
            'why' => 'Constructor promotion declares the property and assigns it right in the constructor parameters. You write the name and type once instead of three times, so they can\'t drift out of sync.',
            'url' => self::MANUAL . 'language.oop5.decon.php#language.oop5.decon.constructor.promotion',
        ],
        'StringableForToStringRector' => [
            'label' => 'Implement Stringable for __toString()',
            'why' => 'The Stringable interface marks a class that can be turned into a string. Adding it lets type checks like `string|Stringable` accept your objects and makes the intent clear at the top of the class.',
            'url' => self::MANUAL . 'class.stringable.php',
        ],
        'ClassOnThisVariableObjectRector' => [
            'label' => 'Use static::class',
            'why' => '`static::class` gives you the name of the class the method was called on, the same thing `$this::class` returns. It reads more clearly and also works in static methods, where there is no `$this`.',
            'url' => self::MANUAL . 'language.oop5.late-static-bindings.php',
        ],
        'AddParamBasedOnParentClassMethodRector' => [
            'label' => "Match the parent method's parameters",
            'why' => "A child method that drops a parameter from the parent's signature breaks the parent's contract. PHP 8.0 makes incompatible signatures a fatal error, so the child method needs the same parameters.",
            'url' => self::MANUAL . 'migration80.incompatible.php',
        ],
        'FinalPrivateToPrivateVisibilityRector' => [
            'label' => 'Drop final from the private method',
            'why' => "Child classes can't see a private method, so `final` doesn't stop anything. PHP 8.0 warns about `final private`, and removing `final` keeps the behavior the same.",
            'url' => self::MANUAL . 'migration80.incompatible.php',
        ],
        'SetStateToStaticRector' => [
            'label' => 'Make __set_state() static',
            'why' => 'PHP calls `__set_state()` on the class, not on an object, to rebuild an object exported with `var_export()`. PHP 8.0 requires the method to be declared static.',
            'url' => self::MANUAL . 'language.oop5.magic.php#object.set-state',
        ],
        'ClassOnObjectRector' => [
            'label' => 'Use $object::class',
            'why' => '`$object::class` returns the same class name as `get_class( $object )` without a function call. It also matches the `Foo::class` syntax you already use for class names.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.class.class',
        ],
        'GetHeadersArgumentFormatRector' => [
            'label' => 'Pass true to get_headers()',
            'why' => 'The second argument of `get_headers()` is a true or false switch for an associative array. PHP 8.0 declares it as a boolean, so passing `true` instead of `1` says what you mean and matches the signature.',
            'url' => self::MANUAL . 'function.get-headers.php',
        ],
        'VersionCompareFuncCallArgumentRector' => [
            'label' => 'Use a standard version_compare() operator',
            'why' => '`version_compare()` accepts a short list of operators like `>=` and `ge`. PHP 8.0 throws an error for anything else, such as `gte`, where older versions quietly returned null.',
            'url' => self::MANUAL . 'function.version-compare.php',
        ],
        'StrEndsWithRector' => [
            'label' => 'Use str_ends_with()',
            'why' => '`str_ends_with()` checks the end of a string in one readable call. The `substr()` and `strlen()` version takes a second look to understand and is easy to get wrong by one character.',
            'url' => self::MANUAL . 'function.str-ends-with.php',
        ],
        'StrStartsWithRector' => [
            'label' => 'Use str_starts_with()',
            'why' => '`str_starts_with()` checks the start of a string in one readable call. You no longer need `strpos() === 0` or a `substr()` and `strlen()` pair to say the same thing.',
            'url' => self::MANUAL . 'function.str-starts-with.php',
        ],
        'StrContainsRector' => [
            'label' => 'Use str_contains()',
            'why' => '`str_contains()` returns true or false, so you skip the `strpos() !== false` check. That check is easy to get wrong, because a match at position 0 is falsy.',
            'url' => self::MANUAL . 'function.str-contains.php',
        ],
        'ChangeSwitchToMatchRector' => [
            'label' => 'Replace switch with match',
            'why' => '`match` compares with `===`, so `"1"` and `1` never match by accident. It returns a value, has no `break` to forget, and throws an error when nothing matches instead of silently doing nothing.',
            'url' => self::MANUAL . 'control-structures.match.php',
        ],
        'GetDebugTypeRector' => [
            'label' => 'Use get_debug_type()',
            'why' => '`get_debug_type()` gives you the class name for objects and the type name for everything else in one call. It replaces the `is_object()` ternary and uses the same type names you write in your code, like `int` and `float`.',
            'url' => self::MANUAL . 'function.get-debug-type.php',
        ],
        'TernaryToNullsafeCoalesceRector' => [
            'label' => 'Use the nullsafe operator (?->)',
            'why' => 'The `?->` operator calls the method only when the object isn\'t null, and returns null otherwise. That replaces the null check ternary with one short expression.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.nullsafe',
        ],
        'StaticCallToFuncCallRector' => [
            'label' => 'Use the built-in function',
            'why' => 'PHP now has a built-in function that does what this static helper call does. Using it removes a dependency on the helper library for this check.',
            'url' => self::MANUAL . 'migration80.new-features.php',
        ],

        // PHP 8.1 and newer
        'AnnotationToAttributeRector' => ['label' => 'Replace annotation with an attribute'],
        'ReadOnlyPropertyRector' => ['label' => 'Make property readonly'],
        'ArrayToFirstClassCallableRector' => ['label' => 'Use first-class callable syntax'],
        'FunctionFirstClassCallableRector' => ['label' => 'Use first-class callable syntax'],
        'ClosureFromCallableToFirstClassCallableRector' => ['label' => 'Use first-class callable syntax'],
        'ClosureDelegatingCallToFirstClassCallableRector' => ['label' => 'Use first-class callable syntax'],
        'ArrowFunctionDelegatingCallToFirstClassCallableRector' => ['label' => 'Use first-class callable syntax'],
        'NullToStrictStringFuncCallArgRector' => ['label' => 'Avoid passing null to a string parameter'],
        'ReadOnlyClassRector' => ['label' => 'Make class readonly'],
        'VariableInStringInterpolationFixerRector' => ['label' => 'Use {$var} in string interpolation'],
        'Utf8DecodeEncodeToMbConvertEncodingRector' => ['label' => 'Use mb_convert_encoding()'],
        'AddTypeToConstRector' => ['label' => 'Add types to class constants'],
        'JsonValidateRector' => ['label' => 'Use json_validate()'],
        'AddOverrideAttributeToOverriddenMethodsRector' => ['label' => 'Add the #[\Override] attribute'],
        'DynamicClassConstFetchRector' => ['label' => 'Use dynamic class constant fetch'],
        'ForeachToArrayFindRector' => ['label' => 'Use array_find()'],
        'ForeachToArrayFindKeyRector' => ['label' => 'Use array_find_key()'],
        'ForeachToArrayAnyRector' => ['label' => 'Use array_any()'],
        'ForeachToArrayAllRector' => ['label' => 'Use array_all()'],
        'NewMethodCallWithoutParenthesesRector' => ['label' => 'Drop the parentheses around new'],
        'ExplicitNullableParamTypeRector' => ['label' => 'Make the nullable parameter type explicit'],
        'ArrayFirstLastRector' => ['label' => 'Use array_first() or array_last()'],
        'AddOverrideAttributeToOverriddenPropertiesRector' => ['label' => 'Add the #[\\Override] attribute'],
        'MinMaxToClampRector' => ['label' => 'Use clamp()'],
        'ConstructorReadonlyAssignToDefaultRector' => ['label' => 'Use a default value on the readonly property'],
    ];

    public static function describe(string $ruleClass): string
    {
        $short = self::shortName($ruleClass);

        if (isset(self::RULES[$short])) {
            return self::RULES[$short]['label'];
        }

        $base = preg_replace('/Rector$/', '', $short);
        $words = strtolower((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $base));

        return ucfirst($words);
    }

    /** Why the change helps, in a few sentences, or null for a rule with no entry yet. */
    public static function why(string $ruleClass): ?string
    {
        return self::RULES[self::shortName($ruleClass)]['why'] ?? null;
    }

    /** The PHP manual page for the feature, or null for a rule with no entry yet. */
    public static function manualUrl(string $ruleClass): ?string
    {
        return self::RULES[self::shortName($ruleClass)]['url'] ?? null;
    }

    private static function shortName(string $ruleClass): string
    {
        return substr($ruleClass, (int) strrpos('\\' . $ruleClass, '\\'));
    }
}
