<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WpPhpModernizer\RuleDescriptions;
use WpPhpModernizer\RuleVersions;

final class RuleDescriptionsTest extends TestCase
{
    /** Versions whose rules are fully written. Tasks 4-7 add to this; Task 7 removes the filter. */
    private const COVERED = ['5.2', '5.3', '5.4', '5.5', '5.6', '7.0', '7.1', '7.2', '7.3', '7.4', '8.0', '8.1', '8.2', '8.3', '8.4', '8.5', '8.6'];

    /** @return iterable<string, array{string}> */
    public static function coveredRules(): iterable
    {
        foreach (RuleVersions::rules() as $rule => $version) {
            if (in_array($version, self::COVERED, true)) {
                yield "{$version} {$rule}" => [$rule];
            }
        }
    }

    #[DataProvider('coveredRules')]
    public function test_every_rule_has_label_why_and_manual_link(string $rule): void
    {
        self::assertNotSame('', RuleDescriptions::describe($rule));
        self::assertMatchesRegularExpression('/^\S.*[.!?]$/s', (string) RuleDescriptions::why($rule));
        self::assertStringStartsWith('https://www.php.net/manual/en/', (string) RuleDescriptions::manualUrl($rule));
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
