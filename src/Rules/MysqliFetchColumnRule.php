<?php

declare(strict_types=1);

namespace staabm\PHPStanDba\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\ArgumentsNormalizer;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\UnionType;
use PHPStan\Type\VerbosityLevel;
use staabm\PHPStanDba\MysqliReflection\MysqliResultObjectType;

/** @implements Rule<CallLike> */
final class MysqliFetchColumnRule implements Rule
{
    private ReflectionProvider $reflectionProvider;

    private bool $reportMaybes;

    public function __construct(
        ReflectionProvider $reflectionProvider,
        #[AutowiredParameter]
        bool $reportMaybes
    ) {
        $this->reflectionProvider = $reflectionProvider;
        $this->reportMaybes = $reportMaybes;
    }

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node instanceof FuncCall && ! $node instanceof MethodCall) {
            return [];
        }

        foreach ($node->getArgs() as $arg) {
            if ($arg->unpack) {
                return [];
            }
        }

        if ($node instanceof FuncCall) {
            if (! $node->name instanceof Node\Name
                || ! $this->reflectionProvider->hasFunction($node->name, $scope)
            ) {
                return [];
            }

            $reflection = $this->reflectionProvider->getFunction($node->name, $scope);
            if (strtolower($reflection->getName()) !== 'mysqli_fetch_column') {
                return [];
            }

            $acceptor = ParametersAcceptorSelector::selectFromArgs(
                $scope,
                $node->getArgs(),
                $reflection->getVariants(),
                $reflection->getNamedArgumentsVariants(),
            );
            $call = ArgumentsNormalizer::reorderFuncArguments($acceptor, $node);
            if ($call === null) {
                return [];
            }

            $args = $call->getArgs();
            if (! isset($args[0], $args[1])) {
                return [];
            }

            $resultType = $scope->getType($args[0]->value);

            $columnArg = $args[1];
        } else { // MethodCall
            if (! $node->name instanceof Node\Identifier
                || strtolower($node->name->toString()) !== 'fetch_column'
            ) {
                return [];
            }

            $resultType = $scope->getType($node->var);

            $reflection = $scope->getMethodReflection($resultType, $node->name->toString());
            if ($reflection === null) {
                return [];
            }

            $acceptor = ParametersAcceptorSelector::selectFromArgs(
                $scope,
                $node->getArgs(),
                $reflection->getVariants(),
                $reflection->getNamedArgumentsVariants(),
            );
            $call = ArgumentsNormalizer::reorderMethodArguments($acceptor, $node);
            if ($call === null) {
                return [];
            }

            $args = $call->getArgs();
            if (! isset($args[0])) {
                return [];
            }
            $columnArg = $args[0];
        }

        $rowType = MysqliResultObjectType::getUnionRowType($resultType);
        if ($rowType === null) {
            return [];
        }
        $numericRowType = MysqliResultObjectType::getRowTypeForMode($rowType);
        if ($numericRowType === null) {
            return [];
        }

        // if $column can be non-integer, don't report it as out of range.
        // PHPStan will already complain about the mismatching arg type.
        $columnType = $scope->getType($columnArg->value);
        if ($columnType instanceof UnionType) {
            foreach ($columnType->getTypes() as $innerType) {
                if (! $innerType->isInteger()->yes()) {
                    return [];
                }
            }
        } elseif (! $columnType->isInteger()->yes()) {
            return [];
        }

        $hasOffset = $numericRowType->hasOffsetValueType($columnType);
        if (! $this->reportMaybes && $hasOffset->maybe()) {
            return [];
        }
        if (! $hasOffset->yes()) {
            return [
                RuleErrorBuilder::message(sprintf(
                    'Column offset %s %s out of range; valid offsets are %s.',
                    $columnType->describe(VerbosityLevel::value()),
                    $hasOffset->maybe() ? 'may be' : 'is',
                    $numericRowType->getIterableKeyType()->describe(VerbosityLevel::value()),
                ))
                    ->identifier('dba.columnOffset')
                    ->line($columnArg->value->getStartLine())
                    ->build(),
            ];
        }
        return [];
    }
}
