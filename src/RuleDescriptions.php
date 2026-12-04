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
        // PHP 5.2 to 7.0
        'VarToPublicPropertyRector' => [
            'label' => 'Use public instead of var',
            'why' => '`var` is an old PHP 4 way of declaring a property, and it means the same thing as `public`. Writing `public` says the visibility out loud, the same way every other property in modern code does.',
            'url' => self::MANUAL . 'language.oop5.visibility.php',
        ],
        'ContinueToBreakInSwitchRector' => [
            'label' => 'Use break instead of continue in switch',
            'why' => 'Inside a `switch`, `continue` acts like `break`, which surprises most people reading it. PHP 7.3 warns about it, and `break` says what the code actually does.',
            'url' => self::MANUAL . 'control-structures.continue.php',
        ],
        'RemoveFuncCallArgRector' => [
            'label' => 'Remove the argument the function no longer takes',
            'why' => "A newer PHP removed or ignores this argument. Leaving it out keeps the call working the same way and avoids a deprecation notice or an error.",
            'url' => self::MANUAL . 'appendices.php',
        ],
        'DirNameFileConstantToDirConstantRector' => [
            'label' => 'Use __DIR__',
            'why' => '`__DIR__` is the folder of the current file, the same value as `dirname( __FILE__ )`. PHP works it out at compile time, so there is no function call, and it is shorter to read.',
            'url' => self::MANUAL . 'language.constants.magic.php',
        ],
        'TernaryToElvisRector' => [
            'label' => 'Use the short ternary ?:',
            'why' => '`$a ?: $b` returns `$a` when it is truthy and `$b` otherwise, so you only write `$a` once. The WordPress Coding Standards don\'t allow it, which is why you only see this with `--ignore-wpcs`.',
            'url' => self::MANUAL . 'language.operators.comparison.php#language.operators.comparison.ternary',
        ],
        'ReplaceHttpServerVarsByServerRector' => [
            'label' => 'Use $_SERVER and the other superglobals',
            'why' => 'The long `$HTTP_*_VARS` arrays were removed in PHP 5.4, so this code gets an undefined variable instead of the request data. The superglobals like `$_SERVER` and `$_GET` hold the same values.',
            'url' => self::MANUAL . 'language.variables.superglobals.php',
        ],
        'ExplicitPublicClassMethodRector' => [
            'label' => 'Declare the method public',
            'why' => 'A method with no visibility keyword is public, but the reader has to know that rule. Writing `public` makes it explicit, and the WordPress Coding Standards ask for it.',
            'url' => self::MANUAL . 'language.oop5.visibility.php',
        ],
        'LongArrayToShortArrayRector' => [
            'label' => 'Use short array syntax []',
            'why' => '`[]` does the same thing as `array()` with less to type. The WordPress Coding Standards ask for `array()`, which is why you only see this with `--ignore-wpcs`.',
            'url' => self::MANUAL . 'language.types.array.php',
        ],
        'RemoveZeroBreakContinueRector' => [
            'label' => 'Remove the 0 from break or continue',
            'why' => 'PHP 5.4 stopped accepting `break 0` and `continue 0`, and they cause a fatal error. A plain `break` or `continue` does what the 0 was meant to do.',
            'url' => self::MANUAL . 'control-structures.break.php',
        ],
        'RemoveReferenceFromCallRector' => [
            'label' => 'Remove the & from the call',
            'why' => 'Passing `&$var` when calling a function was removed in PHP 5.4 and is a fatal error. If the function needs a reference, its own definition already asks for one.',
            'url' => self::MANUAL . 'language.references.pass.php',
        ],
        'RenameFunctionRector' => [
            'label' => 'Use the renamed function',
            'why' => 'A newer PHP renamed or replaced the function this code calls, and the old name is deprecated or gone. The new name does the same job.',
            'url' => self::MANUAL . 'appendices.php',
        ],
        'ClassConstantToSelfClassRector' => [
            'label' => 'Use self::class',
            'why' => '`self::class` gives the same class name as `__CLASS__` with the same `::class` syntax you use everywhere else. Tools that rename classes can follow it, which they can\'t do with a magic constant.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.class.class',
        ],
        'StaticToSelfOnFinalClassRector' => [
            'label' => 'Use self::class in a final class',
            'why' => 'A final class has no child classes, so `static::class` and `self::class` always give the same name. `self::class` says that plainly.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.class.class',
        ],
        'GetCalledClassToSelfClassRector' => [
            'label' => 'Use self::class',
            'why' => 'In a final class, `get_called_class()` can only ever return this class. `self::class` gives the same name without a function call.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.class.class',
        ],
        'GetCalledClassToStaticClassRector' => [
            'label' => 'Use static::class',
            'why' => '`static::class` returns the class the method was called on, the same as `get_called_class()`. It skips the function call and matches the `::class` syntax used everywhere else.',
            'url' => self::MANUAL . 'language.oop5.late-static-bindings.php',
        ],
        'PregReplaceEModifierRector' => [
            'label' => 'Use preg_replace_callback()',
            'why' => 'The `/e` modifier ran the replacement as PHP code, which made it easy to inject code. PHP 7.0 removed it, and `preg_replace_callback()` does the same job with a normal function.',
            'url' => self::MANUAL . 'function.preg-replace-callback.php',
        ],
        'StringClassNameToClassConstantRector' => [
            'label' => 'Use Foo::class instead of a string',
            'why' => '`Foo::class` gives the full class name, namespace included. Your editor and tools can follow it, and a typo becomes an error you see instead of a string that quietly points nowhere.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.class.class',
        ],
        'PowToExpRector' => [
            'label' => 'Use the ** operator',
            'why' => '`**` raises a number to a power, the same as `pow()`. It reads like the math it stands for, especially inside a longer calculation.',
            'url' => self::MANUAL . 'language.operators.arithmetic.php',
        ],
        'ListSplitStringRector' => [
            'label' => 'Use str_split() with list()',
            'why' => 'Since PHP 7.0, `list()` no longer splits a string into characters, so every variable ends up null. Running the string through `str_split()` first gets the old result back.',
            'url' => self::MANUAL . 'function.str-split.php',
        ],
        'BreakNotInLoopOrSwitchToReturnRector' => [
            'label' => 'Use return instead of break',
            'why' => 'A `break` outside a loop or `switch` is a fatal error in PHP 7.0. Where the code meant to stop the function, `return` does that.',
            'url' => self::MANUAL . 'control-structures.break.php',
        ],
        'Php4ConstructorRector' => [
            'label' => 'Rename the constructor to __construct()',
            'why' => 'A method named after its class was the PHP 4 way to write a constructor. PHP 7.0 deprecates it and PHP 8.0 treats it as a normal method, so the object would never get set up.',
            'url' => self::MANUAL . 'language.oop5.decon.php',
        ],
        'CallUserMethodRector' => [
            'label' => 'Use call_user_func()',
            'why' => '`call_user_method()` was removed in PHP 7.0. `call_user_func()` with an object and method name calls the same method.',
            'url' => self::MANUAL . 'function.call-user-func.php',
        ],
        'EregToPregMatchRector' => [
            'label' => 'Use preg_match()',
            'why' => 'The `ereg` functions were removed in PHP 7.0. The `preg_` functions match the same patterns, are faster, and are what every current PHP install has.',
            'url' => self::MANUAL . 'function.preg-match.php',
        ],
        'MultiDirnameRector' => [
            'label' => 'Pass a level to dirname()',
            'why' => 'Since PHP 7.0, `dirname()` takes a second argument for how many folders to go up. `dirname( $path, 2 )` says that directly instead of nesting the calls.',
            'url' => self::MANUAL . 'function.dirname.php',
        ],
        'RandomFunctionRector' => [
            'label' => 'Use the newer random functions',
            'why' => 'The newer random functions give better random numbers than the old `rand()` family. `random_int()` is safe to use where the number must be hard to guess, like a token.',
            'url' => self::MANUAL . 'function.random-int.php',
        ],
        'RenameMktimeWithoutArgsToTimeRector' => [
            'label' => 'Use time()',
            'why' => '`mktime()` with no arguments just returns the current timestamp, and PHP 8.0 requires at least one argument. `time()` is the function made for that.',
            'url' => self::MANUAL . 'function.time.php',
        ],
        'ExceptionHandlerTypehintRector' => [
            'label' => 'Type the handler with Throwable',
            'why' => 'Since PHP 7.0, the exception handler also receives `Error` objects, which aren\'t `Exception`s. Typing the parameter as `Throwable` accepts both, so the handler doesn\'t fail on the errors it is meant to catch.',
            'url' => self::MANUAL . 'class.throwable.php',
        ],
        'IfToSpaceshipRector' => [
            'label' => 'Use the <=> operator',
            'why' => '`<=>` compares two values and returns -1, 0 or 1, which is exactly what a sort callback needs. One line replaces the if and else chain.',
            'url' => self::MANUAL . 'language.operators.comparison.php',
        ],
        'EmptyListRector' => [
            'label' => 'Give list() a variable',
            'why' => 'An empty `list()` is a fatal error in PHP 7.0. It needs at least one variable to assign to.',
            'url' => self::MANUAL . 'function.list.php',
        ],
        'ThisCallOnStaticMethodToStaticCallRector' => [
            'label' => 'Call the static method statically',
            'why' => 'Calling a static method with `$this->` hides that it doesn\'t use the object. `static::` says so, and it works inside other static methods where there is no `$this`.',
            'url' => self::MANUAL . 'language.oop5.static.php',
        ],
        'IfIssetToCoalescingRector' => [
            'label' => 'Use the ?? operator',
            'why' => '`??` returns the left side if it is set and not null, and the right side otherwise. It replaces the `isset()` check and the return in one expression.',
            'url' => self::MANUAL . 'language.operators.comparison.php#language.operators.comparison.coalesce',
        ],
        'ReduceMultipleDefaultSwitchRector' => [
            'label' => 'Keep one default in the switch',
            'why' => 'Older PHP quietly ignored every `default` but the last one, and PHP 7.0 makes a second `default` a fatal error. Keeping the one that actually ran leaves the behavior the same.',
            'url' => self::MANUAL . 'control-structures.switch.php',
        ],
        'TernaryToNullCoalescingRector' => [
            'label' => 'Use the ?? operator',
            'why' => '`??` returns the left side if it is set and not null, and the right side otherwise. You write the variable once instead of twice, and it never raises an undefined variable or index notice.',
            'url' => self::MANUAL . 'language.operators.comparison.php#language.operators.comparison.coalesce',
        ],
        'TernaryToSpaceshipRector' => [
            'label' => 'Use the <=> operator',
            'why' => '`<=>` compares two values and returns -1, 0 or 1. It replaces the nested ternary with something you can read at a glance.',
            'url' => self::MANUAL . 'language.operators.comparison.php',
        ],
        'WrapVariableVariableNameInCurlyBracesRector' => [
            'label' => 'Wrap the variable variable in braces',
            'why' => 'PHP 7.0 changed the order it reads expressions like `$$foo->bar`. Curly braces spell out which part is the variable name, so the code means the same thing on every version.',
            'url' => self::MANUAL . 'language.variables.variable.php',
        ],

        // PHP 7.1 to 7.4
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
