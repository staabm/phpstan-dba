<?php

declare(strict_types=1);

namespace staabm\PHPStanDba\Rules;

use PDOStatement;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantArrayType;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\ObjectType;
use staabm\PHPStanDba\Extensions\DbSchemaResultCacheMetaExtension;
use staabm\PHPStanDba\PdoReflection\PdoStatementReflection;
use staabm\PHPStanDba\QueryReflection\PlaceholderValidation;
use staabm\PHPStanDba\QueryReflection\QueryReflection;
use staabm\PHPStanDba\UnresolvableQueryException;

/**
 * @implements Rule<MethodCall>
 *
 * @see PdoStatementExecuteErrorMethodRuleTest
 */
final class PdoStatementExecuteMethodRule implements Rule
{
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $methodCall, Scope $scope): array
    {
        if (! $methodCall->name instanceof Node\Identifier) {
            return [];
        }

        $varType = $scope->getType($methodCall->var);
        $methodReflection = $scope->getMethodReflection($varType, $methodCall->name->toString());
        if (null === $methodReflection) {
            return [];
        }

        if ('execute' !== strtolower($methodReflection->getName())) {
            return [];
        }

        if (! (new ObjectType(PDOStatement::class))->isSuperTypeOf($varType)->yes()) {
            return [];
        }

        return $this->checkErrors($methodReflection, $methodCall, $scope);
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function checkErrors(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): array
    {
        $queryReflection = new QueryReflection();
        $stmtReflection = new PdoStatementReflection();
        $queryExpr = $stmtReflection->findPrepareQueryStringExpression($methodCall);

        if (null === $queryExpr) {
            return [];
        }
        if ($queryReflection->isResolvable($queryExpr, $scope)->no()) {
            return [];
        }

        DbSchemaResultCacheMetaExtension::trackSchemaDependency($scope);

        $args = $methodCall->getArgs();
        if (\count($args) < 1) {
            $parameterKeys = [];
            $parameterValues = [];

            $calls = $stmtReflection->findPrepareBindCalls($methodCall);

            foreach ($calls as $bindCall) {
                $args = $bindCall->getArgs();
                if (\count($args) >= 2) {
                    $keyType = $scope->getType($args[0]->value);
                    if ($keyType instanceof ConstantIntegerType || $keyType instanceof ConstantStringType) {
                        $parameterKeys[] = $keyType;
                        $parameterValues[] = $scope->getType($args[1]->value);
                    }
                }
            }

            $parameterTypes = new ConstantArrayType($parameterKeys, $parameterValues);
        } else {
            $parameterTypes = $queryReflection->resolveParameterTypes($args[0]->value, $scope);
        }

        try {
            $parameters = $queryReflection->resolveParameters($parameterTypes) ?? [];
        } catch (UnresolvableQueryException $exception) {
            return [
                RuleErrorBuilder::message($exception->asRuleMessage())->tip($exception::getTip())->identifier('dba.unresolvableQuery')->line($methodCall->getStartLine())->build(),
            ];
        }

        try {
            $errors = [];
            $placeholderValidation = new PlaceholderValidation();
            foreach ($placeholderValidation->checkQuery($queryExpr, $scope, $parameters) as $error) {
                // make error messages unique
                $errors[$error] = $error;
            }

            // prepare() sees the query without its values, so the query is validated here with the values given to execute().
            // A query without values was validated by prepare() already.
            $syntaxErrors = [];
            foreach ([] === $parameters ? [] : $queryReflection->resolvePreparedQueryStrings($queryExpr, $parameterTypes, $scope) as $queryString) {
                $queryError = $queryReflection->validateQueryString($queryString);
                if (null !== $queryError) {
                    $error = $queryError->asRuleMessage();
                    $syntaxErrors[$error] = $error;
                }
            }
        } catch (UnresolvableQueryException $exception) {
            return [
                RuleErrorBuilder::message($exception->asRuleMessage())->tip($exception::getTip())->identifier('dba.unresolvableQuery')->line($methodCall->getStartLine())->build(),
            ];
        }

        $ruleErrors = [];
        foreach ($syntaxErrors as $error) {
            $ruleErrors[] = RuleErrorBuilder::message($error)->identifier('dba.syntaxError')->line($methodCall->getStartLine())->build();
        }
        foreach ($errors as $error) {
            $ruleErrors[] = RuleErrorBuilder::message($error)->identifier('dba.invalidPlaceholder')->line($methodCall->getStartLine())->build();
        }

        return $ruleErrors;
    }
}
