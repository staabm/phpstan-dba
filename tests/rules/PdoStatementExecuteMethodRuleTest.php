<?php

declare(strict_types=1);

namespace staabm\PHPStanDba\Tests;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use staabm\PHPStanDba\QueryReflection\MysqliQueryReflector;
use staabm\PHPStanDba\QueryReflection\PdoMysqlQueryReflector;
use staabm\PHPStanDba\QueryReflection\PdoPgSqlQueryReflector;
use staabm\PHPStanDba\Rules\PdoStatementExecuteMethodRule;

/**
 * @extends RuleTestCase<PdoStatementExecuteMethodRule>
 */
class PdoStatementExecuteMethodRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(PdoStatementExecuteMethodRule::class);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../../config/dba.neon',
        ];
    }

    public function testParameterErrors(): void
    {
        $expected = [
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                12,
            ],
            [
                'Value :wrongParamName is given, but the query does not contain this placeholder.',
                12,
            ],
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                15,
            ],
            [
                'Value :wrongParamName is given, but the query does not contain this placeholder.',
                15,
            ],
            /*
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                18,
            ],
            [
                'Value :wrongParamValue is given, but the query does not contain this placeholder.',
                18,
            ],
            */
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                21,
            ],
            [
                'Query expects 2 placeholders, but 1 value is given.',
                24,
            ],
            [
                'Query expects placeholder :email, but it is missing from values given.',
                27,
            ],
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                30,
            ],
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                36,
            ],
            [
                'Value :wrongParamName is given, but the query does not contain this placeholder.',
                36,
            ],
            [
                'Value :email is given, but the query does not contain this placeholder.',
                38,
            ],
            [
                'Query expects placeholder :asdsa, but it is missing from values given.',
                54,
            ],
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                61,
            ],
            [
                'Value :wrongParamName is given, but the query does not contain this placeholder.',
                61,
            ],
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                65,
            ],
            [
                'Value :wrongParamName is given, but the query does not contain this placeholder.',
                65,
            ],
            [
                'Query expects placeholder :email, but it is missing from values given.',
                69,
            ],
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                73,
            ],
        ];

        // prepare() and execute() together are validated against the schema. These fixtures test the placeholder
        // parsing and do not match the test schema, or use MySQL syntax.
        $expected = array_merge($expected, $this->schemaErrorsInParameterFixture());
        usort($expected, static fn (array $a, array $b): int => $a[1] <=> $b[1]);

        $this->analyse([__DIR__ . '/data/pdo-stmt-execute-error.php'], $expected);
    }

    public function testSyntaxErrors(): void
    {
        $this->analyse([__DIR__ . '/data/pdo-stmt-execute-syntax-error.php'], $this->syntaxErrors());
    }

    public function testNamedPlaceholderBug(): void
    {
        $this->analyse([__DIR__ . '/data/named-placeholder-bug.php'], []);
    }

    public function testPlaceholderBug(): void
    {
        $this->analyse([__DIR__ . '/data/placeholder-bug.php'], [
            [
                'Query expects 2-3 placeholders, but 1-3 values are given.',
                42,
            ],
            [
                'Query expects 2 placeholders, but no values are given.',
                48,
            ],
        ]);
    }

    public function testSubclassedPdoStatement(): void
    {
        $this->analyse([__DIR__ . '/data/pdo-stmt-execute-subclassed.php'], [
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                14,
            ],
            [
                'Value :wrongParamName is given, but the query does not contain this placeholder.',
                14,
            ],
            [
                'Query expects placeholder :adaid, but it is missing from values given.',
                18,
            ],
        ]);
    }

    /**
     * @return list<array{string, int}>
     */
    private function schemaErrorsInParameterFixture(): array
    {
        if (MysqliQueryReflector::NAME === getenv('DBA_REFLECTOR')) {
            return [
                [
                    "Query error: Unknown column 'ak.adaid' in 'on clause' (1054).",
                    86,
                ],
                [
                    "Query error: Unknown column 'ak.adaid' in 'on clause' (1054).",
                    99,
                ],
                [
                    "Query error: Unknown column 'adakzid' in 'where clause' (1054).",
                    110,
                ],
                [
                    "Query error: Unknown column 'payload' in 'field list' (1054).",
                    137,
                ],
            ];
        }

        if (PdoMysqlQueryReflector::NAME === getenv('DBA_REFLECTOR')) {
            return [
                [
                    "Query error: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'ak.adaid' in 'on clause' (42S22).",
                    86,
                ],
                [
                    "Query error: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'ak.adaid' in 'on clause' (42S22).",
                    99,
                ],
                [
                    "Query error: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'adakzid' in 'where clause' (42S22).",
                    110,
                ],
                [
                    "Query error: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'payload' in 'field list' (42S22).",
                    137,
                ],
            ];
        }

        if (PdoPgSqlQueryReflector::NAME === getenv('DBA_REFLECTOR')) {
            return [
                [
                    "Query error: SQLSTATE[42601]: Syntax error: 7 ERROR:  zero-length delimited identifier at or near \"\"\"\"\nLINE 3:                 COALESCE(NULLIF(email, \"\"), email) AS email\n                                               ^ (42601).",
                    86,
                ],
                [
                    "Query error: SQLSTATE[42601]: Syntax error: 7 ERROR:  zero-length delimited identifier at or near \"\"\"\"\nLINE 3:                 COALESCE(NULLIF(email, \"\"), email) AS email\n                                               ^ (42601).",
                    99,
                ],
                [
                    "Query error: SQLSTATE[42703]: Undefined column: 7 ERROR:  column \"adakzid\" does not exist\nLINE 2:             where adakzid = 15 LIMIT 0\n                          ^\nHINT:  Perhaps you meant to reference the column \"ada.adaid\". (42703).",
                    110,
                ],
                [
                    "Query error: SQLSTATE[42703]: Undefined column: 7 ERROR:  column \"payload\" does not exist\nLINE 1: SELECT payload ->> '\$.\"dash-separated\"' = 'bar' FROM ada WHE...\n               ^ (42703).",
                    137,
                ],
                [
                    "Query error: SQLSTATE[42601]: Syntax error: 7 ERROR:  syntax error at or near \"`\"\nLINE 1: EXPLAIN UPDATE `ada` SET email = \"multi\n                       ^ (42601).",
                    147,
                ],
            ];
        }

        throw new \RuntimeException('Unsupported DBA_REFLECTOR ' . getenv('DBA_REFLECTOR'));
    }

    /**
     * @return list<array{string, int}>
     */
    private function syntaxErrors(): array
    {
        if (MysqliQueryReflector::NAME === getenv('DBA_REFLECTOR')) {
            return [
                [
                    "Query error: Table 'phpstan_dba.adasd' doesn't exist (1146).",
                    12,
                ],
                [
                    "Query error: Unknown column 'emial' in 'field list' (1054).",
                    18,
                ],
                [
                    "Query error: Unknown column 'emial' in 'field list' (1054).",
                    25,
                ],
            ];
        }

        if (PdoMysqlQueryReflector::NAME === getenv('DBA_REFLECTOR')) {
            return [
                [
                    "Query error: SQLSTATE[42S02]: Base table or view not found: 1146 Table 'phpstan_dba.adasd' doesn't exist (42S02).",
                    12,
                ],
                [
                    "Query error: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'emial' in 'field list' (42S22).",
                    18,
                ],
                [
                    "Query error: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'emial' in 'field list' (42S22).",
                    25,
                ],
            ];
        }

        if (PdoPgSqlQueryReflector::NAME === getenv('DBA_REFLECTOR')) {
            return [
                [
                    "Query error: SQLSTATE[42P01]: Undefined table: 7 ERROR:  relation \"adasd\" does not exist\nLINE 1: SELECT email FROM adasd WHERE adaid = '1' LIMIT 0\n                          ^ (42P01).",
                    12,
                ],
                [
                    "Query error: SQLSTATE[42703]: Undefined column: 7 ERROR:  column \"emial\" does not exist\nLINE 1: SELECT emial FROM ada WHERE adaid = '1' LIMIT 0\n               ^\nHINT:  Perhaps you meant to reference the column \"ada.email\". (42703).",
                    18,
                ],
                [
                    "Query error: SQLSTATE[42703]: Undefined column: 7 ERROR:  column \"emial\" does not exist\nLINE 1: SELECT emial FROM ada WHERE adaid = '1' LIMIT 0\n               ^\nHINT:  Perhaps you meant to reference the column \"ada.email\". (42703).",
                    25,
                ],
            ];
        }

        throw new \RuntimeException('Unsupported DBA_REFLECTOR ' . getenv('DBA_REFLECTOR'));
    }
}
