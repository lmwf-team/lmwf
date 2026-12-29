<?php

declare(strict_types=1);

namespace LMWF\File;

use LMWF\DataStructures\Filename;
use LMWF\File\Struct\FileConf;

final readonly class FileService
{
    const int IMG_RANDOM_NUMBER_MAX = 9999;

    /**
     * @var list<string>
     */
    const array IMG_SUPPORTED_MIME_TYPES = [
        'image/webp',
    ];

    public function __construct(
        private FileConf $conf,
    ) {
    }

    public function createThumbnails(Filename $filename): void
    {
        new ThumbnailWriter($this->conf)->createThumbnails($filename);
    }

    /**
     * @return string The absolute path, on the disk, of an uploaded file.
     */
    public function getUploadPath(Filename $filename): string
    {
        return "{$this->conf->uploadDirPath}/$filename";
    }

    public function getAvailableImgFilename(Filename $destFilename): Filename
    {
        $mutFilename = $destFilename;
        $i = 0;
        do {
            $randomNumber = random_int(0, self::IMG_RANDOM_NUMBER_MAX * pow(10, $i));
            $mutFilename = $mutFilename->withBasename("{$mutFilename->basename}-{$randomNumber}");
            $i++;
        } while (file_exists($this->getUploadPath($mutFilename)));

        return $mutFilename;
    }

    /**
     * @todo Assume that filenames are one-byte encoded.
     * @todo Assume that filenames are in lowercase.
     * @todo Hard-coded file extensions.
     *
     * @return list<string> Filenames of all images in the uploaded files
     * folder (subfolders not included).
     */
    public function getUploadedImages(): array
    {
        $resourcesDiskPath = $this->conf->uploadDirPath;
        $filenames = scandir($resourcesDiskPath);

        return array_filter(
            $filenames,
            fn ($filename) => in_array(mime_content_type("$resourcesDiskPath/$filename"), self::IMG_SUPPORTED_MIME_TYPES, strict: true)
        ) |> array_values(...);
    }
}
