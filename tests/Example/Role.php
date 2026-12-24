<?php

declare(strict_types=1);

namespace LMWF\Tests\Example;

use LMWF\Http\Security\IRole;

enum Role implements IRole
{
    case Admin;
    case Member;
    case Visitor;
}
