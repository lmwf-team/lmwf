<?php

declare(strict_types=1);

namespace LMWF\Tests\Forms;

use ErrorException;
use GuzzleHttp\Psr7\UploadedFile;
use GuzzleHttp\Psr7\Utils;
use LMWF\Constraint\Struct\StringModel;
use LMWF\File\FileService;
use LMWF\File\Struct\FileConf;
use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Enum\InvalidUploadCode;
use LMWF\Form\Struct\FormIssue;
use LMWF\Form\Struct\InvalidUploadedFile;
use LMWF\Form\Transformer\ImgFileTransformer;
use LMWF\Validation\StringValidator;
use LMWF\Validation\Struct\TypeViolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class ImgFileTransformerTest extends TestCase
{
    private const string VALID_IMG_PATH = __DIR__ . '/../File/resources/Alternate_Example_2.webp';

    private string $uploadDirPath;
    private ImgFileTransformer $transformer;

    #[\Override]
    protected function setUp(): void
    {
        $this->uploadDirPath = sys_get_temp_dir() . '/lmwf_' . bin2hex(random_bytes(8));
        mkdir($this->uploadDirPath);
        $this->transformer = new ImgFileTransformer(new FileService(new FileConf($this->uploadDirPath)), 'img');
        // Same as Kernel's.
        set_error_handler(
            static fn (int $severity, string $msg): bool => throw new ErrorException($msg, 0, $severity),
        );
    }

    #[\Override]
    protected function tearDown(): void
    {
        restore_error_handler();
        array_map(unlink(...), $this->getSavedFiles());
        rmdir($this->uploadDirPath);
    }

    public function testValidImage(): void
    {
        $filename = $this->transformer->transformSubmittedData([], ['img' => $this->createValidUpload()]);

        self::assertIsString($filename);
        self::assertSame(["{$this->uploadDirPath}/$filename"], $this->getSavedFiles());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidImages(): array
    {
        return [
            'empty' => [''],
            'text' => ['not an image'],
            'truncated' => [substr((string) file_get_contents(self::VALID_IMG_PATH), 0, 100)],
        ];
    }

    #[DataProvider('invalidImages')]
    public function testInvalidImageIsRefusedByValidator(string $content): void
    {
        $upload = new UploadedFile(Utils::streamFor($content), strlen($content), UPLOAD_ERR_OK, 'a.png');
        $value = $this->transformer->transformSubmittedData(['img_previous' => 'old.webp'], ['img' => $upload]);

        self::assertEquals(new InvalidUploadedFile(InvalidUploadCode::NotAnImage, 'a.png'), $value);
        self::assertInstanceOf(TypeViolation::class, new StringValidator(new StringModel())->validate($value));
        self::assertSame([], $this->getSavedFiles());
    }

    public function testFailedUploads(): void
    {
        $codes = [
            UPLOAD_ERR_INI_SIZE => InvalidUploadCode::TooBig,
            UPLOAD_ERR_FORM_SIZE => InvalidUploadCode::TooBig,
            UPLOAD_ERR_PARTIAL => InvalidUploadCode::PartiallyUploaded,
        ];
        foreach ($codes as $phpCode => $code) {
            self::assertEquals(
                new InvalidUploadedFile($code, 'a.png'),
                $this->transformer->transformSubmittedData([], ['img' => $this->createFailedUpload($phpCode)]),
            );
        }
    }

    public function testServerMisconfigurationIsAnException(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->transformer->transformSubmittedData([], ['img' => $this->createFailedUpload(UPLOAD_ERR_NO_TMP_DIR)]);
    }

    public function testPreviousImageIsKeptIfThereIsNoNewOne(): void
    {
        $files = ['img' => $this->createFailedUpload(UPLOAD_ERR_NO_FILE)];

        self::assertNull($this->transformer->transformSubmittedData([], $files));
        self::assertSame(
            'old.webp',
            $this->transformer->transformSubmittedData(['img_previous' => 'old.webp'], $files),
        );
        foreach (['../old.webp', 'old', '', ['old.webp']] as $previous) {
            self::assertEquals(
                new FormIssue(FormIssueCode::MalformedInput, 'img_previous'),
                $this->transformer->transformSubmittedData(['img_previous' => $previous], $files),
            );
        }
    }

    public function testImageTooWideForWebp(): void
    {
        $img = imagecreate(16384, 1);
        self::assertNotFalse($img);
        imagecolorallocate($img, 0, 0, 0);
        $stream = Utils::streamFor(Utils::tryFopen('php://temp', 'w+'));
        ob_start();
        imagepng($img);
        $stream->write((string) ob_get_clean());
        $stream->rewind();

        self::assertEquals(
            new InvalidUploadedFile(InvalidUploadCode::TooBig, 'a.png'),
            $this->transformer->transformSubmittedData(
                [],
                ['img' => new UploadedFile($stream, null, UPLOAD_ERR_OK, 'a.png')],
            ),
        );
        self::assertSame([], $this->getSavedFiles());
    }

    public function testNestedFilesAreRefusedWithoutSavingAny(): void
    {
        self::assertEquals(
            new FormIssue(FormIssueCode::MalformedInput, 'img'),
            $this->transformer->transformSubmittedData(
                [],
                ['img' => [$this->createValidUpload(), ['nested' => $this->createValidUpload()]]],
            ),
        );
        self::assertSame([], $this->getSavedFiles());
    }

    public function testMissingField(): void
    {
        self::assertEquals(
            new FormIssue(FormIssueCode::MalformedInput, 'img'),
            $this->transformer->transformSubmittedData([], []),
        );
    }

    public function testValidImagesAreSavedEvenIfOthersAreInvalid(): void
    {
        $values = $this->transformer->transformSubmittedData([], ['img' => [
            '0' => $this->createFailedUpload(UPLOAD_ERR_INI_SIZE),
            '1' => $this->createValidUpload(),
        ]]);

        self::assertIsArray($values);
        self::assertEquals(new InvalidUploadedFile(InvalidUploadCode::TooBig, 'a.png'), $values[0]);
        self::assertIsString($values[1]);
        self::assertCount(1, $this->getSavedFiles());
    }

    private function createValidUpload(): UploadedFile
    {
        return new UploadedFile(
            Utils::streamFor((string) file_get_contents(self::VALID_IMG_PATH)),
            null,
            UPLOAD_ERR_OK,
            'My image.webp',
        );
    }

    private function createFailedUpload(int $errorCode): UploadedFile
    {
        return new UploadedFile(Utils::streamFor(''), 0, $errorCode, 'a.png');
    }

    /**
     * @return list<string>
     */
    private function getSavedFiles(): array
    {
        $paths = glob("{$this->uploadDirPath}/*");
        return false === $paths ? [] : $paths;
    }
}
