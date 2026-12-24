<?php

declare(strict_types=1);

namespace LMWF\Tests\Example;

use GuzzleHttp\Psr7\Response;
use LMWF\Http\Routing\Route;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Example of controllers defined as functions.
 */
final class ItemPages
{
    public static function show(ContainerInterface $container, Route $route): ResponseInterface
    {
        return new Response(200, body: "Item {$route->params[0]}");
    }
}
