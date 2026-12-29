<?php

declare(strict_types=1);

namespace LMWF\File;

use LMWF\DataStructures\Filename;
use LMWF\DataStructures\Slug;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\File\Struct\FileConf;
use UnexpectedValueException;

final readonly class ThumbnailWriter
{
    public function __construct(
        private FileConf $conf,
    ) {
    }

    public function createThumbnails(Filename $filename): void
    {
        $fileContent = file_get_contents("{$this->conf->uploadDirPath}/$filename");
        if (false === $fileContent) {
            throw new UnexpectedValueException(
                "Failed to read the destination image '$filename' to create thumbnail.",
                ExceptionCode::FILE_THUMBNAILWRITER_CANNOT_READ_IMAGE->value,
            );
        }

        $originalImg = imagecreatefromstring($fileContent);
        if (false === $originalImg) {
            throw new UnexpectedValueException(
                "Could not create GdImage from content of file '$filename'.",
                ExceptionCode::FILE_THUMBNAILWRITER_INVALID_IMAGE->value,
            );
        }

        list($sizeX, $sizeY) = [imagesx($originalImg), imagesy($originalImg)];

        foreach ($this->conf->thumbnailFormats as $formatId => $format) {
            if ($sizeX <= $format->minSizeX || $sizeY <= $format->minSizeY) {
                return;
            }
            list($newSizeX, $newSizeY) = $format->scale($sizeX, $sizeY);

            $thumbnailImg = imagecreatetruecolor($newSizeX, $newSizeY);
            if (false === $thumbnailImg) {
                throw new UnexpectedValueException(
                    "Could not create empty image with '{$formatId}' thumbnail dimensions for image '{$filename}'.",
                    ExceptionCode::FILE_THUMBNAILWRITER_CANNOT_CREATE_THUMBNAIL->value,
                );
            }

            imagecopyresized($thumbnailImg, $originalImg, 0, 0, 0, 0, $newSizeX, $newSizeY, $sizeX, $sizeY);

            $folderName = new Slug($formatId);

            imagewebp(
                $thumbnailImg,
                "{$this->conf->uploadDirPath}/{$folderName}/{$filename}",
                $format->webpQuality,
            );
        }
    }
}
