<?php

declare(strict_types=1);

namespace LMWF\Tests\Session\Struct;

use LMWF\Session\Enum\SameSite;
use LMWF\Session\Struct\SessionConf;
use PHPUnit\Framework\TestCase;

final class SessionConfTest extends TestCase
{
    public function testDefaultOptionsAreSecure(): void
    {
        self::assertSame([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => true,
            'use_strict_mode' => true,
        ], new SessionConf()->toPhpOptions());
    }

    public function testOptOut(): void
    {
        $options = new SessionConf(isCookieSecure: false, sameSite: SameSite::Strict)->toPhpOptions();
        self::assertFalse($options['cookie_secure']);
        self::assertSame('Strict', $options['cookie_samesite']);
    }
}
