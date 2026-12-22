<?php

namespace Stepanenko3\NovaHealth\Tests;

use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

class CountingCheck extends Check
{
    public static int $runs = 0;

    public function run(): Result
    {
        self::$runs++;

        return Result::make()->failed('Counted')->meta(['runs' => self::$runs]);
    }
}
