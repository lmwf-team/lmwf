<?php

declare(strict_types=1);

namespace LMWF\Tests\Http;

use Closure;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use LMWF\Http\Enum\Access;
use LMWF\Http\Enum\ControllerIssueCode;
use LMWF\Http\HttpRequestHandler;
use LMWF\Http\Struct\ControllerIssue;
use LMWF\Http\Struct\ErrorControllerConf;
use LMWF\Http\Struct\HttpConf;
use LMWF\Http\Struct\PageConf;
use LMWF\Http\Struct\RootRouteDef;
use LMWF\Kernel;
use LMWF\Tests\Example\RoleProvider;
use PHPUnit\Framework\TestCase;

final class ControllerIssueTest extends TestCase
{
    public function testFormIssuesUseTheDefaultErrorControllerByDefault(): void
    {
        self::assertSame(500, $this->getStatusCode(ControllerIssueCode::MalformedForm));
        self::assertSame(500, $this->getStatusCode(ControllerIssueCode::WrongCsrf));
    }

    public function testFormIssuesCanHaveTheirOwnErrorController(): void
    {
        $malformedForm = static fn (): Response => new Response(400);
        $wrongCsrf = static fn (): Response => new Response(403);

        self::assertSame(400, $this->getStatusCode(ControllerIssueCode::MalformedForm, $malformedForm, $wrongCsrf));
        self::assertSame(403, $this->getStatusCode(ControllerIssueCode::WrongCsrf, $malformedForm, $wrongCsrf));
    }

    /**
     * @param ?Closure(): Response $malformedForm
     * @param ?Closure(): Response $wrongCsrf
     */
    private function getStatusCode(
        ControllerIssueCode $code,
        ?Closure $malformedForm = null,
        ?Closure $wrongCsrf = null,
    ): int {
        $error = static fn (): Response => new Response(500);
        $handler = Kernel::initBare([
            HttpConf::class => new HttpConf(
                'http://localhost',
                new RootRouteDef(
                    Access::Public,
                    true,
                    true,
                    new PageConf(static fn (): ControllerIssue => new ControllerIssue($code), 'Home'),
                ),
                csp: [],
                errorControllers: new ErrorControllerConf(
                    $error,
                    $error,
                    $error,
                    $error,
                    $error,
                    malformedForm: $malformedForm,
                    wrongCsrf: $wrongCsrf,
                ),
                roleProviderFqcn: RoleProvider::class,
            ),
        ])->get(HttpRequestHandler::class);

        return $handler->generateResponse(new ServerRequest('POST', '/'))->getStatusCode();
    }
}
