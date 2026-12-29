<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use LMWF\DataStructures\Filename;
use GdImage;
use LMWF\DataStructures\ImgFormat;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\ErrorHandling\Log;
use LMWF\File\FileService;
use LMWF\Form\Enum\FormIssueCode;
use LMWF\Form\Enum\InvalidUploadCode;
use LMWF\Form\Struct\FormIssue;
use LMWF\Form\Struct\InvalidUploadedFile;
use Psr\Http\Message\UploadedFileInterface;
use UnexpectedValueException;

final readonly class ImgFileTransformer implements IFormTransformer
{
    public const PREVIOUS_SUFFIX = '_previous';

    /**
     * Maximum width and height of a WebP image, in pixels.
     */
    private const int WEBP_MAX_SIZE = 16383;

    public function __construct(
        private FileService $fileService,
        private string $name,
        private bool $createThumbnails = true,
    ) {
    }

    /**
     * Save and convert the submitted file and return its public filenames, or
     * return the previously submitted file public filenames.
     *
     * If several files are submitted, those that are valid are saved even if
     * others are not.
     *
     * @return null|list<InvalidUploadedFile|string>|string|FormIssue|InvalidUploadedFile
     */
    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): null|array|string|FormIssue|InvalidUploadedFile
    {
        // Browsers always submit the field, even if no file was selected.
        if (!key_exists($this->name, $uploadedFiles)) {
            return new FormIssue(FormIssueCode::MalformedInput, $this->name);
        }
        $uploaded = $uploadedFiles[$this->name];

        if (is_array($uploaded)) {
            $filenames = [];
            // Filtered first, so that no image is saved if the form is refused.
            $imgs = array_filter($uploaded, fn ($img) => $img instanceof UploadedFileInterface);
            if (count($imgs) !== count($uploaded)) {
                return new FormIssue(FormIssueCode::MalformedInput, $this->name);
            }
            foreach ($imgs as $img) {
                $savedFilename = $this->saveUploadedImage($img);
                if (null !== $savedFilename) {
                    $filenames[] = $savedFilename;
                }
            }
            return $filenames;
        } elseif (!$uploaded instanceof UploadedFileInterface) {
            return new FormIssue(FormIssueCode::MalformedInput, $this->name);
        } else {
            return $this->saveUploadedImage($uploaded) ?? $this->extractPreviousFilename($parsedPayload);
        }
    }

    /**
     * @todo Handle multiple filenames.
     *
     * @param array<mixed> $parsedPayload
     */
    private function extractPreviousFilename(array $parsedPayload): null|string|FormIssue
    {
        if (key_exists($this->name . self::PREVIOUS_SUFFIX, $parsedPayload)) {
            Log::info("Extracting previously uploaded file for {$this->name}.");
            $previouslySubmittedFileFilename = $parsedPayload[$this->name . self::PREVIOUS_SUFFIX];
            $filename = is_string($previouslySubmittedFileFilename) ?
                Filename::tryFromString($previouslySubmittedFileFilename) :
                null;
            return $filename?->getFilename() ?? new FormIssue(FormIssueCode::MalformedInput, $this->name . self::PREVIOUS_SUFFIX);
        } else {
            return null;
        }
    }

    /**
     * @return null|string|InvalidUploadedFile The filename of the saved image,
     * or null if no image was uploaded.
     */
    private function saveUploadedImage(UploadedFileInterface $uploadedFile): null|string|InvalidUploadedFile
    {
        $clientFilename = $uploadedFile->getClientFilename() ?? '';
        switch ($uploadedFile->getError()) {
            case UPLOAD_ERR_OK:
                $streamGdImg = $this->createGdImage($uploadedFile->getStream()->getContents());
                if (null === $streamGdImg) {
                    return new InvalidUploadedFile(InvalidUploadCode::NotAnImage, $clientFilename);
                }
                if (max(imagesx($streamGdImg), imagesy($streamGdImg)) > self::WEBP_MAX_SIZE) {
                    return new InvalidUploadedFile(InvalidUploadCode::TooBig, $clientFilename);
                }

                $destFilename = Filename::fromClientFilename($clientFilename, ext: 'webp')
                    |> $this->fileService->getAvailableImgFilename(...)
                ;

                $destDiskPath = $this->fileService->getUploadPath($destFilename);

                if (!imageistruecolor($streamGdImg)) {
                    imagepalettetotruecolor($streamGdImg);
                }
                imagealphablending($streamGdImg, enable: true);
                imagesavealpha($streamGdImg, enable: true);
                imagewebp($streamGdImg, $destDiskPath, ImgFormat::WEBP_QUALITY_HIGH);

                if ($this->createThumbnails) {
                    $this->fileService->createThumbnails($destFilename);
                }

                return $destFilename->getFilename();

            case UPLOAD_ERR_FORM_SIZE:
            case UPLOAD_ERR_INI_SIZE:
                return new InvalidUploadedFile(InvalidUploadCode::TooBig, $clientFilename);

            case UPLOAD_ERR_PARTIAL:
                return new InvalidUploadedFile(InvalidUploadCode::PartiallyUploaded, $clientFilename);

            case UPLOAD_ERR_NO_FILE:
                return null;

            // The configuration of the server has to be fixed.
            case UPLOAD_ERR_CANT_WRITE:
            case UPLOAD_ERR_EXTENSION:
            case UPLOAD_ERR_NO_TMP_DIR:
                throw new UnexpectedValueException(
                    "Got an unexpected error (code is {$uploadedFile->getError()}) when trying to process uploaded file.",
                    ExceptionCode::FORM_TRANSFORMER_IMGFILETRANSFORMER_SERVER_CANNOT_SAVE_UPLOAD->value,
                );

            default:
                throw new UnexpectedValueException(
                    "Got an unknown error (code is {$uploadedFile->getError()}) when trying to process uploaded file.",
                    ExceptionCode::FORM_TRANSFORMER_IMGFILETRANSFORMER_UNKNOWN_UPLOAD_ERROR->value,
                );
        }
    }

    /**
     * @return ?GdImage Null if the content is not the one of a supported image.
     */
    private function createGdImage(string $content): ?GdImage
    {
        // GD emits a warning if the image is invalid, which Kernel's error
        // handler would turn into an exception.
        set_error_handler(static fn (): bool => true);
        try {
            $img = imagecreatefromstring($content);
        } finally {
            restore_error_handler();
        }
        return false === $img ? null : $img;
    }
}
