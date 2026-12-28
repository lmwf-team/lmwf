<?php

declare(strict_types=1);

namespace LMWF\Tests\DataStructures;

use InvalidArgumentException;
use LMWF\DataStructures\Filename;
use PHPUnit\Framework\TestCase;

final class FilenameTest extends TestCase
{
    public function testInt(): void
    {
        $filename = new Filename('8234-33', 'png');
        self::assertEquals('8234-33.png', $filename->__toString());
    }

    public function testInvalidAccents(): void
    {
        self::expectException(InvalidArgumentException::class);
        new Filename('mon-fichié', 'txt');
    }

    public function testInvalidMisplacedSepBeginning(): void
    {
        self::expectException(InvalidArgumentException::class);
        new Filename('-myfile', 'txt');
    }

    public function testInvalidMisplacedSepEnd(): void
    {
        self::expectException(InvalidArgumentException::class);
        new Filename('myfile-', 'txt');
    }

    public function testInvalidSepInExt(): void
    {
        self::expectException(InvalidArgumentException::class);
        new Filename('myfile', 't-xt');
    }

    public function testInvalidUnderscore(): void
    {
        self::expectException(InvalidArgumentException::class);
        new Filename('my_file', 'txt');
    }

    public function testValid(): void
    {
        $filename = new Filename('my-file', 'txt');
        self::assertEquals($filename->getFilename(), 'my-file.txt');
    }

    public function testWithExt(): void
    {
        self::assertEquals('my-file.ext', new Filename('my-file', 'png')->withExt('ext'));
    }

    public function testFromClientFilename(): void
    {
        foreach (
            [
                ['photo.jpg', 'photo.webp'],
                ['my.photo.jpg', 'my-photo.webp'],
                ['Été 2026.png', 'ete-2026.webp'],
                ['photo', 'photo.webp'],
                ['../../photo.php', 'photo.webp'],
                ['.jpg', 'untitled.webp'],
                ['???.jpg', 'untitled.webp'],
                ['', 'untitled.webp'],
                [str_repeat('a', 250) . '.jpg', str_repeat('a', Filename::CLIENT_BASENAME_MAX_LENGTH) . '.webp'],
            ] as [$clientFilename, $expected]
        ) {
            self::assertSame($expected, Filename::fromClientFilename($clientFilename, 'webp')->getFilename());
        }
    }
}
