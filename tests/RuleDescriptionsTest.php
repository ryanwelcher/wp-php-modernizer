<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WpPhpModernizer\RuleDescriptions;
use WpPhpModernizer\RuleVersions;

final class RuleDescriptionsTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function allRules(): iterable
    {
        foreach (RuleVersions::rules() as $rule => $version) {
            yield "{$version} {$rule}" => [$rule];
        }
    }

    #[DataProvider('allRules')]
    public function test_every_rule_has_label_why_and_manual_link(string $rule): void
    {
        self::assertNotSame('', RuleDescriptions::describe($rule));
        self::assertMatchesRegularExpression('/^\S.*[.!?]$/s', (string) RuleDescriptions::why($rule));
        self::assertStringStartsWith('https://www.php.net/manual/en/', (string) RuleDescriptions::manualUrl($rule));
    }

    /** @return iterable<string, array{string, string}> */
    public static function overclaims(): iterable
    {
        // Facts the final review found wrong: rule => text that must not appear.
        yield '::class does not check the class exists' => ['Rector\Php55\Rector\String_\StringClassNameToClassConstantRector', 'PHP throws an error'];
        yield 'Stringable is added automatically' => ['Rector\Php80\Rector\Class_\StringableForToStringRector', 'lets type checks'];
        yield '__sleep() is only soft-deprecated' => ['Rector\Php85\Rector\Class_\SleepToSerializeRector', 'is deprecated in PHP 8.5'];
        yield '__wakeup() is only soft-deprecated' => ['Rector\Php85\Rector\Class_\WakeupToUnserializeRector', 'is deprecated in PHP 8.5'];
        yield 'FILTER_DEFAULT is not deprecated' => ['Rector\Renaming\Rector\ConstFetch\RenameConstantRector', 'deprecated or gone'];
        yield 'some renames are replacements' => ['Rector\Renaming\Rector\FuncCall\RenameFunctionRector', 'does the same job'];
        yield 'number_format() has no currency symbol' => ['Rector\Php74\Rector\FuncCall\MoneyFormatToNumberFormatRector', 'the same way'];
    }

    #[DataProvider('overclaims')]
    public function test_explanation_does_not_overclaim(string $rule, string $wrong): void
    {
        self::assertStringNotContainsString($wrong, (string) RuleDescriptions::why($rule));
    }

    public function test_cast_explanation_covers_binary(): void
    {
        self::assertStringContainsString('(binary)', (string) RuleDescriptions::why('Rector\Renaming\Rector\Cast\RenameCastRector'));
    }

    public function test_unknown_rule_has_no_explanation(): void
    {
        self::assertNull(RuleDescriptions::why('Rector\Foo\BarRector'));
        self::assertNull(RuleDescriptions::manualUrl('Rector\Foo\BarRector'));
    }

    public function test_known_rules(): void
    {
        self::assertSame('Use constructor property promotion', RuleDescriptions::describe('Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector'));
        self::assertSame('Replace switch with match', RuleDescriptions::describe('Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector'));
        self::assertSame('Use str_contains()', RuleDescriptions::describe('Rector\Php80\Rector\NotIdentical\StrContainsRector'));
        self::assertSame('Add types to class constants', RuleDescriptions::describe('Rector\Php83\Rector\ClassConst\AddTypeToConstRector'));
        self::assertSame('Use short array syntax []', RuleDescriptions::describe('Rector\Php54\Rector\Array_\LongArrayToShortArrayRector'));
        self::assertSame('Use the ?? operator', RuleDescriptions::describe('Rector\Php70\Rector\Ternary\TernaryToNullCoalescingRector'));
        self::assertSame('Use array_find()', RuleDescriptions::describe('Rector\Php84\Rector\Foreach_\ForeachToArrayFindRector'));
        self::assertSame('Use array_first() or array_last()', RuleDescriptions::describe('Rector\Php85\Rector\ArrayDimFetch\ArrayFirstLastRector'));
        self::assertSame('Use clamp()', RuleDescriptions::describe('Rector\Php86\Rector\FuncCall\MinMaxToClampRector'));
        self::assertSame('Use first-class callable syntax', RuleDescriptions::describe('Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector'));
        self::assertSame('Make property readonly', RuleDescriptions::describe('Rector\Php81\Rector\Property\ReadOnlyPropertyRector'));
    }

    public function test_unknown_rule_falls_back_to_humanized_short_name(): void
    {
        self::assertSame('First class callable', RuleDescriptions::describe('Rector\Php81\Rector\Foo\FirstClassCallableRector'));
    }
}
