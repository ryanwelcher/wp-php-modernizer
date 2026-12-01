<?php

declare(strict_types=1);

namespace WpPhpModernizer;

final class RuleDescriptions
{
    private const DESCRIPTIONS = [
        'LongArrayToShortArrayRector' => 'Use short array syntax []',
        'TernaryToNullCoalescingRector' => 'Use the ?? operator',
        'IfIssetToCoalescingRector' => 'Use the ?? operator',
        'ListToArrayDestructRector' => 'Use [] destructuring instead of list()',
        'ClassPropertyAssignToConstructorPromotionRector' => 'Use constructor property promotion',
        'ChangeSwitchToMatchRector' => 'Replace switch with match',
        'StrContainsRector' => 'Use str_contains()',
        'StrStartsWithRector' => 'Use str_starts_with()',
        'StrEndsWithRector' => 'Use str_ends_with()',
        'TernaryToNullsafeCoalesceRector' => 'Use the nullsafe operator (?->)',
        'GetDebugTypeRector' => 'Use get_debug_type()',
        'ClassOnObjectRector' => 'Use $object::class',
        'ClassOnThisVariableObjectRector' => 'Use static::class',
        'StringableForToStringRector' => 'Implement Stringable for __toString()',
        'RemoveUnusedVariableInCatchRector' => 'Drop the unused catch variable',
        'AnnotationToAttributeRector' => 'Replace annotation with an attribute',
        'NullCoalescingOperatorRector' => 'Use the ??= operator',
        'ClosureToArrowFunctionRector' => 'Use an arrow function',
        'ReadOnlyPropertyRector' => 'Make property readonly',
        'ArrayToFirstClassCallableRector' => 'Use first-class callable syntax',
        'FunctionFirstClassCallableRector' => 'Use first-class callable syntax',
        'ClosureFromCallableToFirstClassCallableRector' => 'Use first-class callable syntax',
        'ClosureDelegatingCallToFirstClassCallableRector' => 'Use first-class callable syntax',
        'ArrowFunctionDelegatingCallToFirstClassCallableRector' => 'Use first-class callable syntax',
        'NullToStrictStringFuncCallArgRector' => 'Avoid passing null to a string parameter',
        'ReadOnlyClassRector' => 'Make class readonly',
        'VariableInStringInterpolationFixerRector' => 'Use {$var} in string interpolation',
        'Utf8DecodeEncodeToMbConvertEncodingRector' => 'Use mb_convert_encoding()',
        'AddTypeToConstRector' => 'Add types to class constants',
        'JsonValidateRector' => 'Use json_validate()',
        'AddOverrideAttributeToOverriddenMethodsRector' => 'Add the #[\Override] attribute',
        'DynamicClassConstFetchRector' => 'Use dynamic class constant fetch',
        'ForeachToArrayFindRector' => 'Use array_find()',
        'ForeachToArrayFindKeyRector' => 'Use array_find_key()',
        'ForeachToArrayAnyRector' => 'Use array_any()',
        'ForeachToArrayAllRector' => 'Use array_all()',
        'NewMethodCallWithoutParenthesesRector' => 'Drop the parentheses around new',
        'ExplicitNullableParamTypeRector' => 'Make the nullable parameter type explicit',
        'ArrayFirstLastRector' => 'Use array_first() or array_last()',
        'AddOverrideAttributeToOverriddenPropertiesRector' => 'Add the #[\\Override] attribute',
        'MinMaxToClampRector' => 'Use clamp()',
        'ConstructorReadonlyAssignToDefaultRector' => 'Use a default value on the readonly property',
    ];

    public static function describe(string $ruleClass): string
    {
        $short = substr($ruleClass, (int) strrpos('\\' . $ruleClass, '\\'));

        if (isset(self::DESCRIPTIONS[$short])) {
            return self::DESCRIPTIONS[$short];
        }

        $base = preg_replace('/Rector$/', '', $short);
        $words = strtolower((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $base));

        return ucfirst($words);
    }
}
