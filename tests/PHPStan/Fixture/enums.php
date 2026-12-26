<?php

declare(strict_types=1);

namespace LMWF\Fixture\Enum;

enum ValidEnum
{
}

enum ValidBackedEnum: string
{
}

final readonly class NotAnEnum
{
}

interface AnInterface
{
}

namespace LMWF\Fixture\Enum\Sub;

final readonly class InSubNamespace
{
}

namespace LMWF\Fixture\Enumeration;

final readonly class NotInEnumNamespace
{
}

namespace LMWF\Tests\Fixture\Enum;

final readonly class InTests
{
}
