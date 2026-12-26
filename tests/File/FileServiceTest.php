<?php

declare(strict_types=1);

namespace LMWF\Tests\File;

use LMWF\File\Struct\FileConf;
use LMWF\File\FileService;
use PHPUnit\Framework\TestCase;

final class FileServiceTest extends TestCase
{
    public function testGetUploadedImages(): void
    {
        $fileService = new FileService(new FileConf(__DIR__ . '/resources'));
        self::assertEquals([
            'Alternate_Example_2.webp',
        ], $fileService->getUploadedImages());
    }
}
