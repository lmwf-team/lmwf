<?php

declare(strict_types=1);

namespace LMWF\Tests\Http;

use Closure;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use LMWF\Http\Controller\Issue\ControllerIssue;
use LMWF\Http\Controller\Issue\ControllerIssueCode;
use LMWF\Http\DataStructures\Access;
use LMWF\Http\DataStructures\ErrorControllerConf;
use LMWF\Http\DataStructures\HttpConf;
use LMWF\Http\DataStructures\PageConf;
use LMWF\Http\DataStructures\RootRouteDef;
use LMWF\Http\DataStructures\RouteDef;
use LMWF\Http\HttpRequestHandler;
use LMWF\Http\Routing\Route;
use LMWF\Kernel;
use LMWF\Session\SessionConf;
use LMWF\Session\SessionManager;
use LMWF\Tests\Example\Role;
use LMWF\Tests\Example\RoleProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * @phpstan-import-type controllerfunction from PageConf
 */
final class FunctionControllerTest extends TestCase
{
    public function testFunctionReceivesContainerRouteAndRequest(): void
    {
        $response = $this->request(
            fn (ContainerInterface $container, Route $route, ServerRequestInterface $request) => new Response(
                200,
                body: $container->get(HttpConf::class)->baseUrl . "{$route->path} {$request->getMethod()}",
            ),
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('https://example.org/page GET', $response->getBody()->getContents());
    }

    public function testFunctionReturningIssue(): void
    {
        $response = $this->request(fn () => new ControllerIssue(ControllerIssueCode::ResourceNotFound));

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('GET', $response->getBody()->getContents());
    }

    public function testFunctionIsNotCalledIfAccessIsDenied(): void
    {
        $isCalled = false;
        $response = $this->request(function () use (&$isCalled): ResponseInterface {
            $isCalled = true;
            return new Response(200);
        }, [Role::Admin]);

        self::assertSame(403, $response->getStatusCode());
        self::assertFalse($isCalled);
    }

    /**
     * @param controllerfunction $controller
     * @param non-empty-list<Role>|Access $roles
     */
    private function request(Closure $controller, array|Access $roles = Access::Public): ResponseInterface
    {
        return Kernel::initBare([
            HttpConf::class => new HttpConf(
                'https://example.org',
                new RootRouteDef(Access::Public, true, true, children: [
                    'page' => new RouteDef(new PageConf($controller, 'Page'), roles: $roles),
                ]),
                csp: [],
                errorControllers: new ErrorControllerConf(
                    alreadyLoggedIn: fn () => new Response(500),
                    defaultError: fn () => new Response(500),
                    methodNotSupported: fn () => new Response(501),
                    notFound: fn (ContainerInterface $_, ServerRequestInterface $request) => new Response(404, body: $request->getMethod()),
                    notLoggedIn: fn () => new Response(403),
                ),
                roleProviderFqcn: RoleProvider::class,
            ),
            SessionManager::class => new SessionManager(new SessionConf(), []),
        ])->get(HttpRequestHandler::class)->generateResponse(new ServerRequest('GET', '/page'));
    }
}
