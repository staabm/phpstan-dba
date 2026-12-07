<?php

declare(strict_types=1);

namespace staabm\PHPStanDba\Tests;

use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use staabm\PHPStanDba\QueryReflection\QueryReflection;
use staabm\PHPStanDba\Rules\MysqliFetchColumnRule;

/**
 * @extends RuleTestCase<MysqliFetchColumnRule>
 */
class MysqliFetchColumnRuleTest extends RuleTestCase
{
    private bool $reportMaybes = false;

    protected function setUp(): void
    {
        parent::setUp();

        QueryReflection::getRuntimeConfiguration()->debugMode(true);
    }

    protected function tearDown(): void
    {
        QueryReflection::getRuntimeConfiguration()->debugMode(false);
    }

    protected function getRule(): Rule
    {
        return new MysqliFetchColumnRule(
            self::getContainer()->getByType(ReflectionProvider::class),
            $this->reportMaybes
        );
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../../config/dba.neon',
        ];
    }

    public function testFetchColumnRule(): void
    {
        if ('mysqli' !== getenv('DBA_REFLECTOR')) {
            self::markTestSkipped('Test requires mysqli');
        }
        if (PHP_VERSION_ID < 80100) {
            self::markTestSkipped('Test requires PHP 8.1');
        }
        $this->reportMaybes = true;
        $this->analyse([__DIR__ . '/data/mysqli-fetch-column.php'], [
            [
                'Column offset 999 is out of range; valid offsets are 0|1|2.',
                21,
            ],
            [
                'Column offset -1 is out of range; valid offsets are 0|1|2.',
                24,
            ],
            [
                'Column offset 1001 is out of range; valid offsets are 0|1|2.',
                28,
            ],
            [
                'Column offset 0|9 may be out of range; valid offsets are 0|1|2.',
                31,
            ],
            [
                'Column offset int<0, 8> may be out of range; valid offsets are 0|1|2.',
                35,
            ],
            [
                'Column offset 3 is out of range; valid offsets are 0|1|2.',
                39,
            ],
            [
                'Column offset 7 is out of range; valid offsets are 0|1.',
                46,
            ],
            [
                'Column offset int<2, max> may be out of range; valid offsets are 0|1|2.',
                50,
            ],
            [
                'Column offset -2 is out of range; valid offsets are 0|1|2.',
                65,
            ],
            [
                'Column offset 999 is out of range; valid offsets are 0|1|2.',
                68,
            ],
            [
                'Column offset 0|9 may be out of range; valid offsets are 0|1|2.',
                71,
            ],
            [
                'Column offset int<0, 8> may be out of range; valid offsets are 0|1|2.',
                75,
            ],
            [
                'Column offset 3 is out of range; valid offsets are 0|1|2.',
                79,
            ],
            [
                'Column offset 7 is out of range; valid offsets are 0|1.',
                86,
            ],
            [
                'Column offset int<2, max> may be out of range; valid offsets are 0|1|2.',
                90,
            ],
        ]);
    }

    public function testFetchColumnRuleNoMaybes(): void
    {
        if ('mysqli' !== getenv('DBA_REFLECTOR')) {
            self::markTestSkipped('Test requires mysqli');
        }
        if (PHP_VERSION_ID < 80100) {
            self::markTestSkipped('Test requires PHP 8.1');
        }
        $this->reportMaybes = false;
        $this->analyse([__DIR__ . '/data/mysqli-fetch-column.php'], [
            [
                'Column offset 999 is out of range; valid offsets are 0|1|2.',
                21,
            ],
            [
                'Column offset -1 is out of range; valid offsets are 0|1|2.',
                24,
            ],
            [
                'Column offset 1001 is out of range; valid offsets are 0|1|2.',
                28,
            ],
            [
                'Column offset 3 is out of range; valid offsets are 0|1|2.',
                39,
            ],
            [
                'Column offset 7 is out of range; valid offsets are 0|1.',
                46,
            ],
            [
                'Column offset -2 is out of range; valid offsets are 0|1|2.',
                65,
            ],
            [
                'Column offset 999 is out of range; valid offsets are 0|1|2.',
                68,
            ],
            [
                'Column offset 3 is out of range; valid offsets are 0|1|2.',
                79,
            ],
            [
                'Column offset 7 is out of range; valid offsets are 0|1.',
                86,
            ],
        ]);
    }
}
