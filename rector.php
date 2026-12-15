<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Class_\{CompleteDynamicPropertiesRector, ConvertStaticToSelfRector};
use Rector\CodeQuality\Rector\Empty_\SimplifyEmptyCheckOnEmptyArrayRector;
use Rector\CodeQuality\Rector\If_\ExplicitBoolCompareRector;
use Rector\Config\Level\{CodeQualityLevel, DeadCodeLevel, TypeDeclarationLevel};
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassConst\RemoveUnusedPrivateClassConstantRector;
use Rector\DeadCode\Rector\ClassMethod\{
    RemoveDuplicatedReturnSelfDocblockRector,
    RemoveUselessParamTagRector,
    RemoveUselessReturnTagRector,
    RemoveUselessUnionReturnDocblockRector,
};
use Rector\DeadCode\Rector\If_\RemoveAlwaysTrueIfConditionRector;
use Rector\DeadCode\Rector\MethodCall\RemoveNullArgOnNullDefaultParamRector;
use Rector\DeadCode\Rector\Property\RemoveUselessVarTagRector;
use Rector\DeadCode\Rector\Stmt\RemoveUnreachableStatementRector;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php84\Rector\MethodCall\NewMethodCallWithoutParenthesesRector;
use Rector\Strict\Rector\Empty_\DisallowedEmptyRuleFixerRector;
use Rector\TypeDeclaration\Rector\Class_\TypedPropertyFromCreateMockAssignRector;
use Rector\TypeDeclaration\Rector\ClassMethod\NarrowObjectReturnTypeRector;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromAssignsRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/database',
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withTypeCoverageLevel(count(TypeDeclarationLevel::RULES))
    ->withDeadCodeLevel(count(DeadCodeLevel::RULES))
    ->withCodeQualityLevel(count(CodeQualityLevel::RULES))
    ->withPhpSets(php85: true)
    ->withSkip([
        ClosureToArrowFunctionRector::class,
        CompleteDynamicPropertiesRector::class,
        DisallowedEmptyRuleFixerRector::class,
        ExplicitBoolCompareRector::class,
        ConvertStaticToSelfRector::class,
        RemoveAlwaysTrueIfConditionRector::class,
        RemoveNullArgOnNullDefaultParamRector::class,
        RemoveUnreachableStatementRector::class,
        RemoveDuplicatedReturnSelfDocblockRector::class,
        // Docblock tags are required by the BestIt PHPCS sniffs; Rector must not strip them.
        RemoveUselessParamTagRector::class,
        RemoveUselessReturnTagRector::class,
        RemoveUselessVarTagRector::class,
        // PDepend (PHPMD) cannot parse `new Foo()->bar()` yet.
        NewMethodCallWithoutParenthesesRector::class,
        RemoveUselessUnionReturnDocblockRector::class,
        NarrowObjectReturnTypeRector::class,
        SimplifyEmptyCheckOnEmptyArrayRector::class,
        TypedPropertyFromAssignsRector::class,
        TypedPropertyFromCreateMockAssignRector::class,
        // These rules parse the Testbench traits of a test class, which crashes Rector's PHPStan on the circular
        // @phpstan-import-type of the Testbench classes (a test property is set in setUp(), so it is never readonly).
        ReadOnlyPropertyRector::class => [__DIR__ . '/tests'],
        RemoveUnusedPrivateClassConstantRector::class => [__DIR__ . '/tests'],
    ]);
