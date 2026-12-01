<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\TestCase;
use WpPhpModernizer\RuleDescriptions;

final class RuleDescriptionsTest extends TestCase
{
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
