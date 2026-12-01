<?php

declare(strict_types=1);

namespace WpPhpModernizer\Tests;

use PHPUnit\Framework\TestCase;
use WpPhpModernizer\RuleVersions;

final class RuleVersionsTest extends TestCase
{
    public function test_version_comes_from_the_set_that_introduces_the_rule(): void
    {
        self::assertSame('5.4', RuleVersions::versionOf('Rector\Php54\Rector\Array_\LongArrayToShortArrayRector'));
        self::assertSame('7.0', RuleVersions::versionOf('Rector\Php70\Rector\Ternary\TernaryToNullCoalescingRector'));
        self::assertSame('7.4', RuleVersions::versionOf('Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector'));
        self::assertSame('8.0', RuleVersions::versionOf('Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector'));
        self::assertSame('8.1', RuleVersions::versionOf('Rector\Php81\Rector\Property\ReadOnlyPropertyRector'));
        self::assertSame('8.3', RuleVersions::versionOf('Rector\Php83\Rector\ClassConst\AddTypeToConstRector'));
        self::assertSame('8.4', RuleVersions::versionOf('Rector\Php84\Rector\Foreach_\ForeachToArrayFindRector'));
        self::assertSame('8.6', RuleVersions::versionOf('Rector\Php86\Rector\FuncCall\MinMaxToClampRector'));
    }

    public function test_unknown_rule_has_no_version(): void
    {
        self::assertNull(RuleVersions::versionOf('Rector\Foo\NotARealRector'));
    }

    public function test_sets_cover_52_to_86(): void
    {
        self::assertSame(['5.2', '5.3', '5.4', '5.5', '5.6', '7.0', '7.1', '7.2', '7.3', '7.4', '8.0', '8.1', '8.2', '8.3', '8.4', '8.5', '8.6'], RuleVersions::VERSIONS);
    }

    public function test_recommended_version_is_wordpress_org_recommendation(): void
    {
        self::assertSame('8.3', RuleVersions::RECOMMENDED);
    }
}
