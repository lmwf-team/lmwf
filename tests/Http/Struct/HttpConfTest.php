<?php

declare(strict_types=1);

namespace LMWF\Tests\Http\Struct;

use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\Tests\Factory\HttpConfFactory;
use PHPUnit\Framework\TestCase;

final class HttpConfTest extends TestCase
{
    public function testBaseUrlWithTrailingSlash(): void
    {
        $this->expectExceptionCode(ExceptionCode::HTTP_STRUCT_HTTPCONF_BASE_URL_MUST_NOT_HAVE_TRAILING_SLASH->value);
        HttpConfFactory::create('https://example.org/');
    }
}
