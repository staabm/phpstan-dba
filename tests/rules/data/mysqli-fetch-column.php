<?php // lint >= 8.0

namespace MysqliFetchColumnTest;

use mysqli;
use function PHPStan\Testing\assertType;

class Foo
{
    public function fetchColumn(mysqli $mysqli)
    {
        $result = mysqli_query($mysqli, 'SELECT c_varchar255, c_smallint, c_float FROM typemix');

        // default column
        $col0 = $result->fetch_column();

        // valid column
        $col1 = $result->fetch_column(1);

        // out-of-range column
        $col999 = $result->fetch_column(999);

        // negative column
        $colm1 = $result->fetch_column(-1);


        // nullsafe method call
        $col1001 = $result?->fetch_column(1001);

        // multiple possible columns (one invalid)
        $col0_or_9 = $result->fetch_column(rand() ? 0 : 9);

        // range of possible columns (some invalid)
        for($i=0; $i<9; $i++) {
            $col0_to_9 = $result->fetch_column($i);
        }

        // named param
        $col3 = $result->fetch_column(column: 3);

        // Query returning one or two fields
        $query = rand()
            ? 'SELECT c_varchar255 FROM typemix'
            : 'SELECT c_smallint, c_float FROM typemix';
        $result2 = mysqli_query($mysqli, $query);
        $col2_7 = $result2->fetch_column(7);

        // Unbounded range
        for($i=2; ; $i++) {
            $col2_to_max = $result->fetch_column($i);
        }
    }

    public function proceduralFetchColumn(mysqli $mysqli)
    {
        $result = mysqli_query($mysqli, 'SELECT c_varchar255, c_smallint, c_float FROM typemix');

        // default column
        $col0 = mysqli_fetch_column($result);

        // valid column
        $col1 = mysqli_fetch_column($result, 1);

        // negative column
        $colm2 = mysqli_fetch_column($result, -2);

        // out-of-range column
        $col999 = mysqli_fetch_column($result, 999);

        // multiple possible columns (one invalid)
        $col0_or_9 = mysqli_fetch_column($result, rand() ? 0 : 9);

        // range of possible columns (some invalid)
        for($i=0; $i<9; $i++) {
            $col0_to_9 = mysqli_fetch_column($result, $i);
        }

        // named param
        $col3 = mysqli_fetch_column(result: $result, column: 3);

        // Query returning one or two fields. column 1 is valid for only one
        $query = rand()
            ? 'SELECT c_varchar255 FROM typemix'
            : 'SELECT c_smallint, c_float FROM typemix';
        $result2 = mysqli_query($mysqli, $query);
        $col2_7 = mysqli_fetch_column($result2, 7);

        // Unbounded range
        for($i=2; ; $i++) {
            $col2_to_max = mysqli_fetch_column($result, $i);
        }
    }

    public function fetchNonIntegerColumn(mysqli $mysqli)
    {
        $result = mysqli_query($mysqli, 'SELECT c_varchar255, c_smallint, c_float FROM typemix');
        $col_str = $result->fetch_column('string');
        $col_str_or_1 = $result->fetch_column(rand() ? 'string' : 1);

        $col_str = mysqli_fetch_column($result, 'string');
        $col_str_or_1 = mysqli_fetch_column($result, rand() ? 'string' : 1);
    }
}
