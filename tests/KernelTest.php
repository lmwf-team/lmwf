<?php

declare(strict_types=1);

namespace LMWF\Tests;

use GuzzleHttp\Psr7\ServerRequest;
use LMWF\Database\DatabaseManager;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\File\Struct\FileConf;
use LMWF\Form\Struct\FormFieldConf;
use LMWF\Form\Enum\FormFieldType;
use LMWF\Form\FormFactory;
use LMWF\Form\Transformer\ImgFileTransformer;
use LMWF\Form\Transformer\StringTransformer;
use LMWF\Http\HttpRequestHandler;
use LMWF\Kernel;
use LMWF\KernelConf;
use LMWF\Session\Struct\SessionConf;
use LMWF\Session\SessionManager;
use LMWF\Tests\Example\AppConf;
use LMWF\Tests\Example\LocalConf;
use LMWF\Tests\Example\RoleProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

/**
 * Checks that the example configuration works with the actual container.
 */
final class KernelTest extends TestCase
{
    public function testExampleConfHandlesRequests(): void
    {
        $handler = $this->initKernel(AppConf::kernel(), AppConf::file())->get(HttpRequestHandler::class);

        self::assertSame(200, $handler->generateResponse(new ServerRequest('GET', '/'))->getStatusCode());
        self::assertSame(403, $handler->generateResponse(new ServerRequest('GET', '/admin/users/1'))->getStatusCode());
        self::assertSame('Item 5', $handler->generateResponse(new ServerRequest('GET', '/items/5'))->getBody()->getContents());
        self::assertSame('pong', $handler->generateResponse(new ServerRequest('GET', '/ping'))->getBody()->getContents());

        $notFoundResponse = $handler->generateResponse(new ServerRequest('GET', '/unknown'));
        self::assertSame(404, $notFoundResponse->getStatusCode());
        self::assertSame('This page does not exist.', $notFoundResponse->getBody()->getContents());
    }

    public function testAccessDependsOnRoles(): void
    {
        foreach ([RoleProvider::ADMIN_USERNAME => 200, 'someone' => 403] as $username => $expectedStatus) {
            $session = new SessionManager(new SessionConf(), []);
            $session->setCurrentUsername($username);
            $handler = $this->initKernel(AppConf::kernel(), null, $session)->get(HttpRequestHandler::class);

            $response = $handler->generateResponse(new ServerRequest('GET', '/admin/users/1'));
            self::assertSame($expectedStatus, $response->getStatusCode(), "Unexpected status for '$username'.");
        }
    }

    public function testAppSettingsAreAvailable(): void
    {
        $container = $this->initKernel(AppConf::kernel(), AppConf::file());

        self::assertSame('localhost', $container->get(LocalConf::class)->dbHost);
    }

    public function testDatabaseManagerIsAvailable(): void
    {
        self::assertInstanceOf(DatabaseManager::class, $this->initKernel(AppConf::kernel(), null)->get(DatabaseManager::class));
    }

    public function testFormsWithoutFileConf(): void
    {
        $formFactory = $this->initKernel(AppConf::kernel(), null)->get(FormFactory::class);

        self::assertInstanceOf(StringTransformer::class, $formFactory->createFieldTransformer($this->createField(FormFieldType::Text), 'name'));

        $this->expectExceptionCode(ExceptionCode::FORM_FORMFACTORY_FILE_SERVICE_MISSING->value);
        $formFactory->createFieldTransformer($this->createField(FormFieldType::Img), 'photo');
    }

    public function testFormsWithFileConf(): void
    {
        $this->assertImgFieldIsSupported($this->initKernel(AppConf::kernel(), AppConf::file()));
    }

    /**
     * In production, the container is compiled.
     */
    public function testCompiledContainer(): void
    {
        $cacheDirPath = sys_get_temp_dir() . '/lmwf-' . bin2hex(random_bytes(8));
        try {
            $container = $this->initKernel(new KernelConf(isDev: false, cacheDirPath: $cacheDirPath), AppConf::file());

            self::assertFileExists("$cacheDirPath/CompiledContainer.php");
            $this->assertImgFieldIsSupported($container);
            $response = $container->get(HttpRequestHandler::class)->generateResponse(new ServerRequest('GET', '/'));
            self::assertSame(200, $response->getStatusCode());
        } finally {
            if (file_exists("$cacheDirPath/CompiledContainer.php")) {
                unlink("$cacheDirPath/CompiledContainer.php");
                rmdir($cacheDirPath);
            }
        }
    }

    private function assertImgFieldIsSupported(ContainerInterface $container): void
    {
        self::assertInstanceOf(
            ImgFileTransformer::class,
            $container->get(FormFactory::class)->createFieldTransformer($this->createField(FormFieldType::Img), 'photo'),
        );
    }

    private function createField(FormFieldType $type): FormFieldConf
    {
        return new FormFieldConf('_', null, null, null, true, null, $type, null);
    }

    private function initKernel(
        KernelConf $kernelConf,
        ?FileConf $fileConf,
        SessionManager $session = new SessionManager(new SessionConf(), []),
    ): ContainerInterface {
        return Kernel::init(
            $kernelConf,
            AppConf::http(),
            $fileConf,
            containerDefinitions: [
                LocalConf::class => AppConf::local(),
                SessionManager::class => $session,
            ],
            setCustomErrorHandler: false,
            databaseConf: AppConf::database(),
        );
    }
}
