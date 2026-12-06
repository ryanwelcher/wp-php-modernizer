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
            'why' => '`var` is an old PHP 4 way of declaring a property, and it means the same thing as `public`. Writing `public` matches how every other property in modern code declares it.',
            'url' => self::MANUAL . 'language.oop5.visibility.php',
        ],
        'ContinueToBreakInSwitchRector' => [
            'label' => 'Use break instead of continue in switch',
            'why' => 'Inside a `switch`, `continue` acts like `break`, which surprises most people reading it. PHP 7.3 warns about it, and `break` says what the code does.',
            'url' => self::MANUAL . 'control-structures.continue.php',
        ],
        'RemoveFuncCallArgRector' => [
            'label' => 'Remove the argument the function no longer takes',
            'why' => "A newer PHP removed or ignores this argument. Leaving it out keeps the call working the same way and avoids a deprecation notice or an error.",
            'url' => self::MANUAL . 'appendices.php',
        ],
        'DirNameFileConstantToDirConstantRector' => [
            'label' => 'Use __DIR__',
            'why' => '`__DIR__` is the folder of the current file, the same value as `dirname( __FILE__ )`. PHP fills it in at compile time, so there is no function call, and it is shorter to read.',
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
            'why' => 'A newer PHP renamed, replaced or removed the function this code calls, and the old name is deprecated or gone. Most replacements are drop-in renames, but check that the new function fits how you use it.',
            'url' => self::MANUAL . 'appendices.php',
        ],
        'ClassConstantToSelfClassRector' => [
            'label' => 'Use self::class',
            'why' => '`self::class` gives the same class name as `__CLASS__` with the same `::class` syntax you use everywhere else. Tools that rename classes can follow it, which they can\'t do with a magic constant.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.class.class',
        ],
        'StaticToSelfOnFinalClassRector' => [
            'label' => 'Use self::class in a final class',
            'why' => 'A final class has no child classes, so `static::class` and `self::class` always give the same name. `self::class` makes that obvious.',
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
            'why' => '`Foo::class` gives the full class name, namespace included. Your editor and static analysis tools can follow it to the class and flag a name that doesn\'t exist, which they can\'t do with a plain string.',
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
            'why' => 'Since PHP 7.0, `dirname()` takes a second argument for how many folders to go up. `dirname( $path, 2 )` does it in one call instead of nesting them.',
            'url' => self::MANUAL . 'function.dirname.php',
        ],
        'RandomFunctionRector' => [
            'label' => 'Use the newer random functions',
            'why' => 'The newer random functions give better random numbers than the old `rand()` family. `random_int()` is safe to use where the number must be hard to guess, like a token.',
            'url' => self::MANUAL . 'function.random-int.php',
        ],
        'RenameMktimeWithoutArgsToTimeRector' => [
            'label' => 'Use time()',
            'why' => '`mktime()` with no arguments returns the current timestamp, and PHP 8.0 requires at least one argument. `time()` is the function made for that.',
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
            'why' => 'Calling a static method with `$this->` hides that it doesn\'t use the object. `static::` makes that clear, and it works inside other static methods where there is no `$this`.',
            'url' => self::MANUAL . 'language.oop5.static.php',
        ],
        'IfIssetToCoalescingRector' => [
            'label' => 'Use the ?? operator',
            'why' => '`??` returns the left side if it is set and not null, and the right side otherwise. It replaces the `isset()` check and the return in one expression.',
            'url' => self::MANUAL . 'language.operators.comparison.php#language.operators.comparison.coalesce',
        ],
        'ReduceMultipleDefaultSwitchRector' => [
            'label' => 'Keep one default in the switch',
            'why' => 'Older PHP quietly ignored every `default` but the last one, and PHP 7.0 makes a second `default` a fatal error. Keeping the one that ran leaves the behavior the same.',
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
        'AssignArrayToStringRector' => [
            'label' => 'Start with an array, not a string',
            'why' => 'Adding an item with `$value[] = ...` to an empty string turned it into an array in older PHP. Since PHP 7.1 that is a fatal error, so the variable needs to start out as an array.',
            'url' => self::MANUAL . 'language.types.array.php',
        ],
        'BinaryOpBetweenNumberAndStringRector' => [
            'label' => 'Use a number in the math',
            'why' => 'Doing math with a string that isn\'t a number raises a warning since PHP 7.1 and a `TypeError` in some cases since PHP 8.0. Using the number it stood for keeps the result the same without the warning.',
            'url' => self::MANUAL . 'language.types.numeric-strings.php',
        ],
        'IsIterableRector' => [
            'label' => 'Use is_iterable()',
            'why' => '`is_iterable()` checks for an array or a `Traversable` object in one call. The name tells you what you\'re checking, not how.',
            'url' => self::MANUAL . 'function.is-iterable.php',
        ],
        'RemoveExtraParametersRector' => [
            'label' => 'Remove the extra arguments',
            'why' => 'This call passes more arguments than the function accepts, and they are ignored. Built-in functions throw an `ArgumentCountError` for that since PHP 8.0, so removing them keeps the call working.',
            'url' => self::MANUAL . 'functions.arguments.php',
        ],
        'ListToArrayDestructRector' => [
            'label' => 'Use [] destructuring instead of list()',
            'why' => '`[ $a, $b ] = $pair;` pulls values out of an array the same way `list()` does. It matches how you write arrays, and since PHP 7.1 it can pull values out by key as well.',
            'url' => self::MANUAL . 'language.types.array.php#language.types.array.syntax.destructuring',
        ],
        'MultiExceptionCatchRector' => [
            'label' => 'Catch several exceptions in one block',
            'why' => 'Since PHP 7.1 one `catch` can list several exception types separated by `|`. When the handling code is the same, you write it once instead of copying it into each block.',
            'url' => self::MANUAL . 'class.exception.php',
        ],
        'ListEachRector' => [
            'label' => 'Use key() and current() instead of each()',
            'why' => '`each()` was deprecated in PHP 7.2 and removed in PHP 8.0. `key()`, `current()` and `next()` do the same steps one at a time.',
            'url' => self::MANUAL . 'function.key.php',
        ],
        'ReplaceEachAssignmentWithKeyCurrentRector' => [
            'label' => 'Use key() and current() instead of each()',
            'why' => '`each()` was deprecated in PHP 7.2 and removed in PHP 8.0. Reading the key and value with `key()` and `current()` gives you the same data.',
            'url' => self::MANUAL . 'function.current.php',
        ],
        'CreateFunctionToAnonymousFunctionRector' => [
            'label' => 'Use an anonymous function',
            'why' => '`create_function()` built a function from a string of code with `eval()`, which was slow and easy to inject into. It was removed in PHP 8.0, and an anonymous function does the same job as real code.',
            'url' => self::MANUAL . 'functions.anonymous.php',
        ],
        'GetClassOnNullRector' => [
            'label' => 'Check for null before get_class()',
            'why' => 'Passing null to `get_class()` warns in PHP 7.2 and throws a `TypeError` in PHP 8.0. Checking for null first keeps the code from failing when the value is missing.',
            'url' => self::MANUAL . 'function.get-class.php',
        ],
        'ParseStrWithResultArgumentRector' => [
            'label' => 'Pass a result array to parse_str()',
            'why' => 'Without its second argument, `parse_str()` creates variables in the current scope, which can overwrite ones you already have. PHP 8.0 requires the result array, so the values land somewhere you control.',
            'url' => self::MANUAL . 'function.parse-str.php',
        ],
        'StringifyDefineRector' => [
            'label' => "Pass the constant's name as a string",
            'why' => 'The first argument of `define()` is the name of the constant, as a string. Passing anything else relies on PHP converting it, which can define the wrong name.',
            'url' => self::MANUAL . 'function.define.php',
        ],
        'StringsAssertNakedRector' => [
            'label' => 'Pass the expression to assert()',
            'why' => 'Older PHP ran a string passed to `assert()` as code with `eval()`. That was deprecated in PHP 7.2 and removed in PHP 8.0, so the check needs to be a real expression.',
            'url' => self::MANUAL . 'function.assert.php',
        ],
        'UnsetCastRector' => [
            'label' => 'Use null or unset() instead of (unset)',
            'why' => 'The `(unset)` cast always returned null, and PHP 8.0 removed it. Assigning `null` or calling `unset()` says which of the two you meant.',
            'url' => self::MANUAL . 'language.types.type-juggling.php',
        ],
        'WhileEachToForeachRector' => [
            'label' => 'Use foreach instead of while and each()',
            'why' => '`each()` was removed in PHP 8.0. `foreach` walks the array the same way, and it doesn\'t depend on where the array\'s internal pointer happens to be.',
            'url' => self::MANUAL . 'control-structures.foreach.php',
        ],
        'IsCountableRector' => [
            'label' => 'Use is_countable()',
            'why' => '`is_countable()` checks for an array or a `Countable` object in one call. It is the check you need before `count()`, which throws a `TypeError` on anything else in PHP 8.0.',
            'url' => self::MANUAL . 'function.is-countable.php',
        ],
        'SensitiveConstantNameRector' => [
            'label' => 'Match the case of the constant',
            'why' => 'Case-insensitive constants were deprecated in PHP 7.3 and removed in PHP 8.0. Using the exact name the constant was defined with keeps the code working.',
            'url' => self::MANUAL . 'function.define.php',
        ],
        'ArrayKeyFirstLastRector' => [
            'label' => 'Use array_key_first() or array_key_last()',
            'why' => '`array_key_first()` and `array_key_last()` give you the first or last key in one call. They don\'t move the array\'s internal pointer the way `reset()` or `end()` with `key()` do.',
            'url' => self::MANUAL . 'function.array-key-first.php',
        ],
        'ArrayKeysToArrayKeyFirstLastRector' => [
            'label' => 'Use array_key_first() or array_key_last()',
            'why' => '`array_key_first()` and `array_key_last()` read one key directly. Building the whole list with `array_keys()` to take one key does extra work on every call.',
            'url' => self::MANUAL . 'function.array-key-first.php',
        ],
        'RegexDashEscapeRector' => [
            'label' => 'Escape the - in the regex',
            'why' => 'PHP 7.3 moved to a stricter regex engine. A `-` in a character class that could be read as a range now makes the pattern fail, and escaping it as `\\-` means a literal dash.',
            'url' => self::MANUAL . 'reference.pcre.pattern.syntax.php',
        ],
        'SensitiveDefineRector' => [
            'label' => 'Define the constant case-sensitive',
            'why' => 'The third argument of `define()` made a constant case-insensitive. That was deprecated in PHP 7.3 and removed in PHP 8.0.',
            'url' => self::MANUAL . 'function.define.php',
        ],
        'SetCookieRector' => [
            'label' => 'Pass setcookie() an options array',
            'why' => 'Since PHP 7.3, `setcookie()` takes an options array instead of a long list of positional arguments. You can see which value is which, and it is the only way to set `samesite`.',
            'url' => self::MANUAL . 'function.setcookie.php',
        ],
        'StringifyStrNeedlesRector' => [
            'label' => 'Pass the needle as a string',
            'why' => 'Before PHP 8.0, a number passed as the needle was treated as a character code, so searching for `5` looked for a different character. Casting it to a string searches for what you meant on every version.',
            'url' => self::MANUAL . 'function.strpos.php',
        ],
        'SensitiveHereNowDocRector' => [
            'label' => 'Rename the heredoc marker',
            'why' => 'Since PHP 7.3 the closing marker of a heredoc can be indented. A line inside the text that starts with the marker word would end the heredoc early, so the marker needs a name the text never uses.',
            'url' => self::MANUAL . 'language.types.string.php#language.types.string.syntax.heredoc',
        ],
        'ConsistentImplodeRector' => [
            'label' => 'Pass the separator to implode() first',
            'why' => '`implode()` used to accept its arguments in either order. Array first was deprecated in PHP 7.4 and removed in PHP 8.0, so the separator goes first.',
            'url' => self::MANUAL . 'function.implode.php',
        ],
        'CurlyToSquareBracketArrayStringRector' => [
            'label' => 'Use [] instead of {} for offsets',
            'why' => 'Reading a character or item with curly braces, like `$value{0}`, was deprecated in PHP 7.4 and removed in PHP 8.0. Square brackets do the same thing.',
            'url' => self::MANUAL . 'language.types.string.php#language.types.string.substr',
        ],
        'NullCoalescingOperatorRector' => [
            'label' => 'Use the ??= operator',
            'why' => '`$value ??= $default;` sets the value only when it is missing or null. You write the variable once instead of twice, which matters when it is a long array key.',
            'url' => self::MANUAL . 'language.operators.assignment.php',
        ],
        'ClosureToArrowFunctionRector' => [
            'label' => 'Use an arrow function',
            'why' => 'An arrow function is a one-expression closure that can read variables from the surrounding code without a `use` list. Short callbacks for things like `array_map()` read as one line.',
            'url' => self::MANUAL . 'functions.arrow.php',
        ],
        'ArrayKeyExistsOnPropertyRector' => [
            'label' => 'Use property_exists() on objects',
            'why' => 'Calling `array_key_exists()` on an object was deprecated in PHP 7.4 and removed in PHP 8.0. `property_exists()` is the function made for checking an object.',
            'url' => self::MANUAL . 'function.property-exists.php',
        ],
        'FilterVarToAddSlashesRector' => [
            'label' => 'Use addslashes()',
            'why' => 'The `FILTER_SANITIZE_MAGIC_QUOTES` filter was deprecated in PHP 7.4 and removed in PHP 8.0. `addslashes()` does the same escaping.',
            'url' => self::MANUAL . 'function.addslashes.php',
        ],
        'HebrevcToNl2brHebrevRector' => [
            'label' => 'Use nl2br() with hebrev()',
            'why' => '`hebrevc()` was removed in PHP 8.0. Wrapping `hebrev()` in `nl2br()` gives the same output.',
            'url' => self::MANUAL . 'function.hebrev.php',
        ],
        'MbStrrposEncodingArgumentPositionRector' => [
            'label' => 'Move the encoding to the fourth argument',
            'why' => '`mb_strrpos()` used to accept the encoding as its third argument. That was removed in PHP 8.0, so the offset goes third and the encoding fourth.',
            'url' => self::MANUAL . 'function.mb-strrpos.php',
        ],
        'MoneyFormatToNumberFormatRector' => [
            'label' => 'Use number_format()',
            'why' => '`money_format()` was removed in PHP 8.0, and it never worked on Windows. `number_format()` formats the number on every server, but it doesn\'t add a currency symbol or follow the locale, so add those yourself if you need them.',
            'url' => self::MANUAL . 'function.number-format.php',
        ],
        'RestoreIncludePathToIniRestoreRector' => [
            'label' => "Use ini_restore( 'include_path' )",
            'why' => '`restore_include_path()` was removed in PHP 8.0. `ini_restore( \'include_path\' )` resets the setting the same way.',
            'url' => self::MANUAL . 'function.ini-restore.php',
        ],
        'IfToNullCoalescingAssignRector' => [
            'label' => 'Use the ??= operator',
            'why' => '`$value ??= $default;` sets the value only when it is missing or null. One line replaces the `if ( ! isset() )` block.',
            'url' => self::MANUAL . 'language.operators.assignment.php',
        ],
        'RestoreDefaultNullToNullableTypePropertyRector' => [
            'label' => 'Give the nullable property a null default',
            'why' => 'A typed property with no default starts out uninitialized, not null, and reading it throws an `Error`. Adding `= null` gives it the value the `?` type suggests.',
            'url' => self::MANUAL . 'language.oop5.properties.php',
        ],
        'ExportToReflectionFunctionRector' => [
            'label' => 'Use a Reflection object instead of export()',
            'why' => 'The Reflection `export()` methods were removed in PHP 8.0. Creating the Reflection object, or casting it to a string, gives you the same information.',
            'url' => self::MANUAL . 'class.reflectionfunction.php',
        ],
        'ParenthesizeNestedTernaryRector' => [
            'label' => 'Add parentheses to the nested ternary',
            'why' => 'PHP read nested ternaries left to right, the opposite of most languages, so they rarely meant what they looked like. PHP 8.0 requires parentheses, which make the order explicit.',
            'url' => self::MANUAL . 'language.operators.comparison.php#language.operators.comparison.ternary',
        ],
        'RenameCastRector' => [
            'label' => 'Use the short cast name',
            'why' => 'PHP had long aliases for some casts: `(real)`, `(integer)`, `(boolean)`, `(double)` and `(binary)`. `(real)` was removed in PHP 8.0 and PHP 8.5 deprecates the rest, so `(float)`, `(int)`, `(bool)` and `(string)` are the names that keep working.',
            'url' => self::MANUAL . 'language.types.type-juggling.php',
        ],

        // PHP 8.0
        'ArgumentAdderRector' => [
            'label' => 'Add the argument the call now needs',
            'why' => 'The method this code calls changed and now expects another argument. Passing it keeps the call working the same way on newer versions.',
            'url' => self::MANUAL . 'migration80.incompatible.php',
        ],
        'OptionalParametersAfterRequiredRector' => [
            'label' => 'Put optional parameters after required ones',
            'why' => 'A parameter with a default value followed by a required one can never use its default. PHP 8.0 deprecates that order, so giving the later parameter a default too clears the warning.',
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
            'url' => self::MANUAL . 'class.exception.php',
        ],
        'ClassPropertyAssignToConstructorPromotionRector' => [
            'label' => 'Use constructor property promotion',
            'why' => 'Constructor promotion declares the property and assigns it right in the constructor parameters. You write the name and type once instead of three times, so they can\'t drift out of sync.',
            'url' => self::MANUAL . 'language.oop5.decon.php#language.oop5.decon.constructor.promotion',
        ],
        'StringableForToStringRector' => [
            'label' => 'Implement Stringable for __toString()',
            'why' => 'Since PHP 8.0, any class with a `__toString()` method implements `Stringable` automatically. Writing it out puts that right in the class declaration where people can see it, and it\'s what a polyfill needs if the code still runs on PHP 7.',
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
            'why' => 'The second argument of `get_headers()` is a true or false switch for an associative array. PHP 8.0 declares it as a boolean, so passing `true` instead of `1` matches the signature.',
            'url' => self::MANUAL . 'function.get-headers.php',
        ],
        'VersionCompareFuncCallArgumentRector' => [
            'label' => 'Use a standard version_compare() operator',
            'why' => '`version_compare()` accepts a short list of operators like `>=` and `ge`. PHP 8.0 throws an error for anything else, such as `gte`, where older versions returned null.',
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
        'NullToStrictStringFuncCallArgRector' => ['label' => 'Avoid passing null to a string parameter'],
        'AddOverrideAttributeToOverriddenMethodsRector' => ['label' => 'Add the #[\Override] attribute'],
        'ArrowFunctionDelegatingCallToFirstClassCallableRector' => [
            'label' => 'Use first-class callable syntax',
            'why' => 'An arrow function that only passes its arguments to another function can be written as `foo(...)`. It is shorter, and it keeps the target\'s own parameter types. This is never suggested for `add_action()` or `add_filter()`, because a callback written this way can\'t be removed later.',
            'url' => self::MANUAL . 'functions.first_class_callable_syntax.php',
        ],
        'ClosureDelegatingCallToFirstClassCallableRector' => [
            'label' => 'Use first-class callable syntax',
            'why' => 'A closure that only passes its arguments to another function can be written as `foo(...)`. It is shorter, and it keeps the target\'s own parameter types. This is never suggested for `add_action()` or `add_filter()`, because a callback written this way can\'t be removed later.',
            'url' => self::MANUAL . 'functions.first_class_callable_syntax.php',
        ],
        'ClosureFromCallableToFirstClassCallableRector' => [
            'label' => 'Use first-class callable syntax',
            'why' => '`$object->method(...)` creates the same closure as `Closure::fromCallable()`. Your editor can follow it to the method, which it can\'t do with a method name in a string.',
            'url' => self::MANUAL . 'functions.first_class_callable_syntax.php',
        ],
        'FunctionFirstClassCallableRector' => [
            'label' => 'Use first-class callable syntax',
            'why' => '`strtoupper(...)` passes the function itself instead of its name as a string. Your editor can follow it, and a typo becomes an error right away instead of when the callback runs. This is never suggested for `add_action()` or `add_filter()`, because a callback written this way can\'t be removed later.',
            'url' => self::MANUAL . 'functions.first_class_callable_syntax.php',
        ],
        'ArrayToFirstClassCallableRector' => [
            'label' => 'Use first-class callable syntax',
            'why' => '`$this->method(...)` passes the method itself instead of an array with its name in a string. Your editor can follow it, and a typo becomes an error right away. This is never suggested for `add_action()` or `add_filter()`, because a callback written this way can\'t be removed later.',
            'url' => self::MANUAL . 'functions.first_class_callable_syntax.php',
        ],
        'MyCLabsClassToEnumRector' => [
            'label' => 'Use a native enum',
            'why' => 'PHP 8.1 has enums built in, so this class no longer needs the myclabs/php-enum library. A native enum is checked by PHP itself and works with `match` and type declarations.',
            'url' => self::MANUAL . 'language.enumerations.php',
        ],
        'SpatieEnumClassToEnumRector' => [
            'label' => 'Use a native enum',
            'why' => 'PHP 8.1 has enums built in, so this class no longer needs the spatie/enum library. A native enum is checked by PHP itself and works with `match` and type declarations.',
            'url' => self::MANUAL . 'language.enumerations.php',
        ],
        'NullToStrictIntPregSlitFuncCallLimitArgRector' => [
            'label' => 'Pass -1 as the preg_split() limit',
            'why' => 'Passing null to a built-in function that expects an int is deprecated in PHP 8.1. For `preg_split()`, `-1` is the value that means no limit, which is what null was doing.',
            'url' => self::MANUAL . 'function.preg-split.php',
        ],
        'MyCLabsMethodCallToEnumConstRector' => [
            'label' => 'Use the enum case directly',
            'why' => 'With a native enum, each case is a constant like `Status::Draft`, with `->name` and `->value` properties. The library\'s static method calls are no longer needed.',
            'url' => self::MANUAL . 'language.enumerations.php',
        ],
        'RemoveReflectionSetAccessibleCallsRector' => [
            'label' => 'Remove the setAccessible() call',
            'why' => 'Since PHP 8.1, Reflection can read private and protected members without `setAccessible( true )`, so the call does nothing. PHP 8.5 deprecates it.',
            'url' => self::MANUAL . 'reflectionproperty.setaccessible.php',
        ],
        'SpatieEnumMethodCallToEnumConstRector' => [
            'label' => 'Use the enum case directly',
            'why' => 'With a native enum, each case is a constant like `Status::Draft`, with `->name` and `->value` properties. The library\'s static method calls are no longer needed.',
            'url' => self::MANUAL . 'language.enumerations.php',
        ],
        'MyCLabsConstructorCallToEnumFromRector' => [
            'label' => 'Use Enum::from()',
            'why' => 'A native enum can\'t be created with `new`. `Enum::from()` returns the case for a value and throws an error when the value doesn\'t match any case.',
            'url' => self::MANUAL . 'language.enumerations.backed.php',
        ],
        'ReadOnlyPropertyRector' => [
            'label' => 'Make property readonly',
            'why' => 'A `readonly` property can be set once and never changed after that. PHP enforces it, so you can trust the value stays what the constructor set.',
            'url' => self::MANUAL . 'language.oop5.properties.php#language.oop5.properties.readonly-properties',
        ],
        'ReturnNeverTypeRector' => [
            'label' => 'Add the never return type',
            'why' => 'This method always throws or exits, so it never returns. Adding `never` lets PHP and your editor warn about code after the call that can never run.',
            'url' => self::MANUAL . 'language.types.never.php',
        ],
        'ReadOnlyClassRector' => [
            'label' => 'Make class readonly',
            'why' => 'When every property in a class is readonly, PHP 8.2 lets you mark the class itself `readonly` instead. Each property stays readonly, and any new one you add is readonly too.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.class.readonly',
        ],
        'VariableInStringInterpolationFixerRector' => [
            'label' => 'Use {$var} in string interpolation',
            'why' => 'The `${var}` form inside a string is deprecated in PHP 8.2. `{$var}` does the same thing and also works for properties and array items.',
            'url' => self::MANUAL . 'language.types.string.php#language.types.string.parsing',
        ],
        'Utf8DecodeEncodeToMbConvertEncodingRector' => [
            'label' => 'Use mb_convert_encoding()',
            'why' => '`utf8_encode()` and `utf8_decode()` are deprecated in PHP 8.2. Their names suggest they handle any encoding, but they only convert to and from ISO-8859-1. `mb_convert_encoding()` names both encodings so you can see what happens.',
            'url' => self::MANUAL . 'function.mb-convert-encoding.php',
        ],
        'FilesystemIteratorSkipDotsRector' => [
            'label' => 'Add FilesystemIterator::SKIP_DOTS',
            'why' => 'Before PHP 8.2, `FilesystemIterator` always skipped the `.` and `..` entries. Now it only does that when you pass `SKIP_DOTS`, so adding the flag keeps the old behavior.',
            'url' => self::MANUAL . 'class.filesystemiterator.php',
        ],
        'JsonValidateRector' => [
            'label' => 'Use json_validate()',
            'why' => '`json_validate()` checks whether a string is valid JSON without building the decoded data. It reads better and uses less memory than decoding and then checking `json_last_error()`.',
            'url' => self::MANUAL . 'function.json-validate.php',
        ],
        'ReadOnlyAnonymousClassRector' => [
            'label' => 'Make the anonymous class readonly',
            'why' => 'Since PHP 8.3, an anonymous class can be marked `readonly` like a named one. When every property is readonly already, you can mark it once on the class instead of on every property.',
            'url' => self::MANUAL . 'language.oop5.anonymous.php',
        ],
        'AddTypeToConstRector' => [
            'label' => 'Add types to class constants',
            'why' => 'Since PHP 8.3, class constants can declare a type. A child class or interface that overrides the constant then has to keep that type, so the value can\'t change shape.',
            'url' => self::MANUAL . 'language.oop5.constants.php',
        ],
        'CombineHostPortLdapUriRector' => [
            'label' => 'Put the port in the LDAP URI',
            'why' => 'Calling `ldap_connect()` with a separate host and port is deprecated in PHP 8.3. A single URI like `ldap://example.com:389` does the same thing.',
            'url' => self::MANUAL . 'function.ldap-connect.php',
        ],
        'DynamicClassConstFetchRector' => [
            'label' => 'Use dynamic class constant fetch',
            'why' => 'Since PHP 8.3 you can read a class constant by a name in a variable with `Foo::{$name}`. It replaces building a string for `constant()`, and your editor can tell which class you mean.',
            'url' => self::MANUAL . 'language.oop5.constants.php',
        ],
        'RemoveGetClassGetParentClassNoArgsRector' => [
            'label' => 'Use self::class or parent::class',
            'why' => 'Calling `get_class()` or `get_parent_class()` with no arguments is deprecated in PHP 8.3. `self::class` and `parent::class` give the same names.',
            'url' => self::MANUAL . 'function.get-class.php',
        ],
        'ForeachToArrayAllRector' => [
            'label' => 'Use array_all()',
            'why' => '`array_all()` returns true when every item passes your check. It replaces a loop with a flag and a `break`, so you can tell what it\'s checking from the name alone.',
            'url' => self::MANUAL . 'function.array-all.php',
        ],
        'ForeachToArrayAnyRector' => [
            'label' => 'Use array_any()',
            'why' => '`array_any()` returns true as soon as one item passes your check. It replaces a loop with a flag and a `break`, so you can tell what it\'s checking from the name alone.',
            'url' => self::MANUAL . 'function.array-any.php',
        ],
        'ForeachToArrayFindKeyRector' => [
            'label' => 'Use array_find_key()',
            'why' => '`array_find_key()` returns the key of the first item that passes your check, or null if none does. It replaces a loop that stores the key and breaks.',
            'url' => self::MANUAL . 'function.array-find-key.php',
        ],
        'ForeachToArrayFindRector' => [
            'label' => 'Use array_find()',
            'why' => '`array_find()` returns the first item that passes your check, or null if none does. It replaces a loop that stores the match and breaks.',
            'url' => self::MANUAL . 'function.array-find.php',
        ],
        'AddEscapeArgumentRector' => [
            'label' => 'Pass the escape argument',
            'why' => 'PHP 8.4 deprecates calling the CSV functions without the `escape` argument, because its default is likely to change. Passing it keeps today\'s behavior no matter what the default becomes.',
            'url' => self::MANUAL . 'function.str-getcsv.php',
        ],
        'RoundingModeEnumRector' => [
            'label' => 'Use the RoundingMode enum',
            'why' => 'Since PHP 8.4, `round()` accepts a `RoundingMode` enum, like `RoundingMode::HalfAwayFromZero`, instead of a `PHP_ROUND_*` constant. The names say how each mode rounds, and PHP rejects a value that isn\'t a mode.',
            'url' => self::MANUAL . 'enum.roundingmode.php',
        ],
        'NewMethodCallWithoutParenthesesRector' => [
            'label' => 'Drop the parentheses around new',
            'why' => 'Since PHP 8.4 you can call a method right on `new Foo()` without wrapping it in parentheses. The WordPress Coding Standards ask for the parentheses, which is why you only see this with `--ignore-wpcs`.',
            'url' => self::MANUAL . 'language.oop5.basic.php#language.oop5.basic.new',
        ],
        'ExplicitNullableParamTypeRector' => [
            'label' => 'Make the nullable parameter type explicit',
            'why' => 'A parameter like `string $name = null` quietly accepts null even though the type says string. PHP 8.4 deprecates that, and `?string` says it out loud.',
            'url' => self::MANUAL . 'language.types.declarations.php#language.types.declarations.nullable',
        ],
        'ArrayFirstLastRector' => [
            'label' => 'Use array_first() or array_last()',
            'why' => '`array_first()` and `array_last()` return the first or last value in one call. They replace looking up the key first, or copying the array with `array_values()`.',
            'url' => self::MANUAL . 'function.array-first.php',
        ],
        'SleepToSerializeRector' => [
            'label' => 'Use __serialize() instead of __sleep()',
            'why' => 'PHP 8.5 soft-deprecates `__sleep()`, so there\'s no warning yet, but the manual recommends `__serialize()` instead. It returns the data to store as an array, which gives you full control and works with private properties of parent classes.',
            'url' => self::MANUAL . 'language.oop5.magic.php#object.serialize',
        ],
        'WakeupToUnserializeRector' => [
            'label' => 'Use __unserialize() instead of __wakeup()',
            'why' => 'PHP 8.5 soft-deprecates `__wakeup()`, so there\'s no warning yet, but the manual recommends `__unserialize()` instead. It receives the stored data as an array, so you rebuild the object from it directly.',
            'url' => self::MANUAL . 'language.oop5.magic.php#object.unserialize',
        ],
        'NullDebugInfoReturnRector' => [
            'label' => 'Return an array from __debugInfo()',
            'why' => '`__debugInfo()` should return an array, and returning null is deprecated in PHP 8.5. An empty array shows the same nothing in `var_dump()`.',
            'url' => self::MANUAL . 'language.oop5.magic.php#object.debuginfo',
        ],
        'ArrayKeyExistsNullToEmptyStringRector' => [
            'label' => "Use '' instead of null as the key",
            'why' => 'PHP has always stored a null array key as an empty string. Passing null to `array_key_exists()` is deprecated in PHP 8.5, and `\'\'` is the key it was looking for anyway.',
            'url' => self::MANUAL . 'function.array-key-exists.php',
        ],
        'ChrArgModuloRector' => [
            'label' => 'Keep the chr() value between 0 and 255',
            'why' => '`chr()` wraps numbers outside 0 to 255 around, and passing them is deprecated in PHP 8.5. Taking `% 256` makes that wrap visible and keeps the same result.',
            'url' => self::MANUAL . 'function.chr.php',
        ],
        'OrdSingleByteRector' => [
            'label' => 'Pass ord() a single character',
            'why' => '`ord()` only reads the first byte of a string, and passing a longer string is deprecated in PHP 8.5. Passing just the first character makes that obvious.',
            'url' => self::MANUAL . 'function.ord.php',
        ],
        'RemoveFinfoBufferContextArgRector' => [
            'label' => 'Remove the context argument',
            'why' => '`finfo_buffer()` never used its context argument, and PHP 8.5 deprecates passing it. Leaving it out changes nothing.',
            'url' => self::MANUAL . 'function.finfo-buffer.php',
        ],
        'AddOverrideAttributeToOverriddenPropertiesRector' => [
            'label' => 'Add the #[\Override] attribute',
            'why' => 'Since PHP 8.5, `#[\Override]` can mark a property that overrides one in a parent class. If the parent property is renamed or removed, PHP raises an error instead of the child quietly keeping a property nothing uses.',
            'url' => self::MANUAL . 'class.override.php',
        ],
        'ShellExecFunctionCallOverBackticksRector' => [
            'label' => 'Use shell_exec() instead of backticks',
            'why' => 'Backticks run a shell command, which is easy to miss when reading code. PHP 8.5 deprecates them, and `shell_exec()` does the same thing with a name you can search for.',
            'url' => self::MANUAL . 'function.shell-exec.php',
        ],
        'ColonAfterSwitchCaseRector' => [
            'label' => 'Use a colon after case',
            'why' => 'PHP has accepted a semicolon after `case`, but nobody expects it there. PHP 8.5 deprecates it, and a colon is what every other `case` uses.',
            'url' => self::MANUAL . 'control-structures.switch.php',
        ],
        'RemoveFuncCallRector' => [
            'label' => 'Remove the call that no longer does anything',
            'why' => 'A newer PHP made this function do nothing and deprecated it. For example, PHP 8.0 frees cURL handles and images on its own, so `curl_close()` and `imagedestroy()` have nothing left to do.',
            'url' => self::MANUAL . 'appendices.php',
        ],
        'RenameClassConstFetchRector' => [
            'label' => 'Use the renamed constant',
            'why' => 'A newer PHP moved or renamed this class constant, and the old name is deprecated or gone. The new constant has the same value.',
            'url' => self::MANUAL . 'appendices.php',
        ],
        'RenameConstantRector' => [
            'label' => 'Use the renamed constant',
            'why' => 'This constant has a newer name with the same value, and the newer name says more clearly what it does. For example, `FILTER_UNSAFE_RAW` makes it obvious that `FILTER_DEFAULT` doesn\'t sanitize anything.',
            'url' => self::MANUAL . 'appendices.php',
        ],
        'RenameMethodRector' => [
            'label' => 'Use the renamed method',
            'why' => 'A newer PHP renamed or replaced this method, and the old name is deprecated or gone. The new name does the same job.',
            'url' => self::MANUAL . 'appendices.php',
        ],
        'ConstructorReadonlyAssignToDefaultRector' => [
            'label' => 'Use a default value on the readonly property',
            'why' => 'Since PHP 8.6, a readonly property can have a default value. When the constructor always sets the same value, putting it on the property shows it where the property is declared.',
            'url' => self::MANUAL . 'language.oop5.properties.php#language.oop5.properties.readonly-properties',
        ],
        'MinMaxToClampRector' => [
            'label' => 'Use clamp()',
            'why' => '`clamp( $value, 0, 100 )` keeps a value inside a range. It reads in the order you think about it, instead of nesting `min()` inside `max()`.',
            'url' => self::MANUAL . 'function.clamp.php',
        ],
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
