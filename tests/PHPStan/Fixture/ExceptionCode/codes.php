<?php

declare(strict_types=1);

namespace LMWF\Fixture\ExceptionCode;

use Exception;
use InvalidArgumentException;
use LMWF\Tests\PHPStan\Fixture\ExceptionCode\Code;

final class SetsItsOwnCode extends Exception
{
    public function __construct()
    {
        parent::__construct('Message', Code::UsedTwice->value);
    }
}

final class ForwardsCode extends Exception
{
    public function __construct(int $code)
    {
        parent::__construct('Message', $code);
    }
}

final class ForgetsCode extends Exception
{
    public function __construct()
    {
        parent::__construct('Message');
    }
}

function valid(Exception $e): never
{
    new \stdClass();
    new SetsItsOwnCode();
    new ForwardsCode(Code::UsedOnce->value);
    new InvalidArgumentException(code: Code::UsedTwice->value);
    throw $e;
}

function invalid(int $code): void
{
    new InvalidArgumentException();
    new InvalidArgumentException('Message');
    new InvalidArgumentException('Message', 12);
    new InvalidArgumentException('Message', $code);
    new ForwardsCode(12);
}
