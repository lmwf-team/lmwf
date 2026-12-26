<?php

declare(strict_types=1);

namespace LMWF\Fixture\Struct;

interface ValidInterface
{
    public int $a { get; }
}

abstract readonly class ValidBase implements ValidInterface
{
    public function __construct(public int $a)
    {
    }
}

final readonly class ValidStruct extends ValidBase
{
}

final class NotReadonly
{
    public int $a = 1;
}

readonly class NotFinal
{
}

final readonly class PrivateProperty
{
    public function __construct(public int $a, private int $b)
    {
    }
}

abstract readonly class ProtectedProperty
{
    public function __construct(protected int $a)
    {
    }
}

final readonly class InheritedProtectedProperty extends ProtectedProperty
{
}

enum NotAClass
{
}

namespace LMWF\Fixture\Struct\Sub;

class InSubNamespace
{
}

namespace LMWF\Fixture\Structure;

class NotInStructNamespace
{
    private int $a = 1;
}

namespace LMWF\Tests\Fixture\Struct;

class InTests
{
    private int $a = 1;
}
