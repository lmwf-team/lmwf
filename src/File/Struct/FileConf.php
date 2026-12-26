<?php

declare(strict_types=1);

namespace LMWF\File\Struct;

use LMWF\DataStructures\ImgFormat;

/**
 * Settings of the File module.
 */
final readonly class FileConf
{
    /**
     * @param non-empty-string $uploadDirPath The absolute path, on the disk, to
     * the folder where uploaded files are stored, without trailing slash.
     * @param array<string, ImgFormat> $thumbnailFormats Formats sorted by size.
     * Each key is the name of the subfolder, in the upload folder, where the
     * thumbnails are stored.
     */
    public function __construct(
        public string $uploadDirPath,
        public array $thumbnailFormats = [],
    ) {
    }
}
