<?php

declare(strict_types=1);

namespace LMWF\Tests\Example;

use GuzzleHttp\Psr7\Response;
use LMWF\Constraint\Factory\VarcharModelFactory;
use LMWF\Database\Struct\DatabaseConf;
use LMWF\Database\Struct\SchemaConf;
use LMWF\Database\Struct\SqlFile;
use LMWF\DataStructures\ImgFormat;
use LMWF\File\Struct\FileConf;
use LMWF\Http\Enum\Access;
use LMWF\Http\Struct\EntTitle;
use LMWF\Http\Struct\ErrorControllerConf;
use LMWF\Http\Struct\HttpConf;
use LMWF\Http\Struct\PageConf;
use LMWF\Http\Struct\RootRouteDef;
use LMWF\Http\Struct\RouteDef;
use LMWF\KernelConf;
use LMWF\Tests\Mocks\Controller1;
use LMWF\Tests\Mocks\Controller2;
use LMWF\Tests\Mocks\MethodNotSupportedController;
use LMWF\Tests\Mocks\NotAuthenticatedController;
use LMWF\Tests\Mocks\ServerErrorController;
use LMWF\Tests\Mocks\UserRepo;
use UnexpectedValueException;

/**
 * Example of an app's configuration. It belongs to the app, not to the library.
 */
final readonly class AppConf
{
    public const string BASE_URL = 'https://example.org';

    public static function kernel(): KernelConf
    {
        return new KernelConf(
            isDev: self::local()->isDev,
            cacheDirPath: __DIR__ . '/var/cache',
        );
    }

    public static function http(): HttpConf
    {
        return new HttpConf(
            baseUrl: self::BASE_URL,
            rootRoute: new RootRouteDef(
                roles: Access::Public,
                isIndexed: true,
                isInHierarchy: true,
                page: new PageConf(Controller1::class, 'Home'),
                children: [
                    // A controller can be a class (see above), a function
                    // defined elsewhere, or a function defined here.
                    'items' => new RouteDef(params: [
                        new PageConf(ItemPages::show(...), 'Item'),
                    ]),
                    'ping' => new RouteDef(
                        new PageConf(fn () => new Response(200, body: 'pong'), 'Ping'),
                        isIndexed: false,
                    ),
                    'admin' => new RouteDef(
                        roles: [Role::Admin],
                        isIndexed: false,
                        children: [
                            // Inherits the settings of "admin". The page is
                            // only defined for paths with an ID: /admin/users/1.
                            'users' => new RouteDef(params: [
                                new PageConf(Controller2::class, new EntTitle(UserRepo::class, '{{ name }}')),
                            ]),
                        ],
                    ),
                ],
            ),
            csp: [
                'default-src' => ["'self'", HttpConf::NONCE_SPECIFIER],
            ],
            errorControllers: new ErrorControllerConf(
                alreadyLoggedIn: ServerErrorController::class,
                defaultError: ServerErrorController::class,
                methodNotSupported: MethodNotSupportedController::class,
                notFound: fn () => new Response(404, body: 'This page does not exist.'),
                notLoggedIn: NotAuthenticatedController::class,
            ),
            roleProviderFqcn: RoleProvider::class,
        );
    }

    public static function file(): FileConf
    {
        return new FileConf(
            uploadDirPath: __DIR__ . '/public/uploads',
            thumbnailFormats: [
                'small' => new ImgFormat(minSizeX: 300, minSizeY: 300, webpQuality: 80),
            ],
        );
    }

    public static function database(): DatabaseConf
    {
        $local = self::local();
        $maxLength = (string) VarcharModelFactory::MAX_LENGTH;
        return new DatabaseConf(
            host: $local->dbHost,
            name: 'example',
            username: $local->dbUsername,
            password: $local->dbPwd,
            sqlDirPath: __DIR__ . '/sql',
            schema: new SchemaConf(
                tables: [new SqlFile('e_item.sql', [$maxLength])],
                alters: [
                    new SqlFile('alter_1.sql', [$maxLength]),
                    new SqlFile('alter_2.sql'),
                ],
                views: [new SqlFile('v_item_visible.sql')],
            ),
        );
    }

    /**
     * PHPStan cannot check a file which is not committed, so its type is
     * checked when the app starts.
     */
    public static function local(): LocalConf
    {
        $local = require __DIR__ . '/conf.local.php';
        if (!$local instanceof LocalConf) {
            throw new UnexpectedValueException('conf.local.php must return a LocalConf object.');
        }
        return $local;
    }
}
