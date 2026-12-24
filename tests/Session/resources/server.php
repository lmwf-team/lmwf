<?php

/**
 * Script run by PHP's built-in web server for SessionHttpTest. The path of the
 * request is the action to perform on the session.
 */

declare(strict_types=1);

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use LMWF\Http\HttpRequestHandler;
use LMWF\Kernel;
use LMWF\Session\SessionManager;
use LMWF\Tests\Example\AppConf;

require __DIR__ . '/../../../vendor/autoload.php';

$container = Kernel::init(AppConf::kernel(), AppConf::http());
$session = $container->get(SessionManager::class);

$headers = [];
switch (ServerRequest::fromGlobals()->getUri()->getPath()) {
    case '/log-in':
        $session->setCurrentUsername('user');
        break;
    case '/log-out':
        $session->logOut();
        break;
    case '/cookies':
        $headers['Set-Cookie'] = ['theme=dark', 'lang=fr'];
        break;
}

$container->get(HttpRequestHandler::class)->sendResponse(
    new Response(200, $headers, $session->getCurrentUsername() ?? ''),
);
