<?php

declare(strict_types=1);

namespace LMWF;

use DI\ContainerBuilder;
use ErrorException;
use LMWF\Database\Struct\DatabaseConf;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\ErrorHandling\Log;
use LMWF\File\Struct\FileConf;
use LMWF\File\FileService;
use LMWF\Form\FormFactory;
use LMWF\Http\Struct\HttpConf;
use LMWF\Session\Struct\SessionConf;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function DI\autowire;
use function DI\get;

/**
 * Provides static methods to initialize the Dependency Injection container,
 * register the configuration of each module as a service, use the specifed
 * logger to initialize the Log class, and to set the error handler to turn any
 * error, warning, or notice into an exception.
 */
final class Kernel
{
    public const string CLI_ID = 'cli';

    /**
     * Initialize the LMWF.
     *
     * Initialize the container (for dependency injection) and register the
     * configuration of each module with it as well as any extra container
     * definitions, initialize the Log class with the provided logger, and
     * register a PHP error handler to turn any error, warning or notice into an
     * exception.
     *
     * @param ?FileConf $fileConf Only needed if the app handles uploaded files.
     * @param SessionConf $sessionConf Secure by default.
     * @param array<string, object> $containerDefinitions The app's own
     * services, including the objects storing its own settings.
     * @param ?LoggerInterface $logger A logger to initialize the Log class
     * with.
     * @param ?DatabaseConf $databaseConf Only needed if the app uses a database.
     */
    public static function init(
        KernelConf $kernelConf,
        HttpConf $httpConf,
        ?FileConf $fileConf = null,
        SessionConf $sessionConf = new SessionConf(),
        array $containerDefinitions = [],
        ?LoggerInterface $logger = null,
        bool $setCustomErrorHandler = true,
        ?DatabaseConf $databaseConf = null,
    ): ContainerInterface {
        $cb = new ContainerBuilder();
        if (!$kernelConf->isDev) {
            $cb->enableCompilation($kernelConf->cacheDirPath);
        }

        $containerDefinitions += [
            KernelConf::class => $kernelConf,
            HttpConf::class => $httpConf,
            SessionConf::class => $sessionConf,
        ];
        if (null !== $fileConf) {
            $containerDefinitions += [
                FileConf::class => $fileConf,
                // PHP-DI does not inject optional parameters by itself.
                FormFactory::class => autowire()->constructorParameter('fileService', get(FileService::class)),
            ];
        }

        if (null !== $databaseConf) {
            $containerDefinitions += [
                DatabaseConf::class => $databaseConf,
            ];
        }

        $container = $cb
            ->addDefinitions($containerDefinitions)
            ->build()
        ;

        Log::init($logger);

        if (true === $setCustomErrorHandler) {
            self::initErrorHandler();
        }

        return $container;
    }

    /**
     * Initialize only the container and only with the provided definitions.
     *
     * The Log class is not initialized nor is the PHP error handler set.
     *
     * @param array<string, object> $containerDefinitions
     */
    public static function initBare(array $containerDefinitions): ContainerInterface
    {
        return new ContainerBuilder()
            ->addDefinitions($containerDefinitions)
            ->build()
        ;
    }

    private static function initErrorHandler(): void
    {
        set_error_handler(function (
            int $severity,
            string $message,
            string $file,
            int $line
        ): bool {
            throw new ErrorException(
                $message,
                ExceptionCode::KERNEL_PHP_ERROR->value,
                $severity,
                $file,
                $line,
            );
        });
    }
}
