<?php

declare(strict_types=1);

namespace LMWF\Form\Struct;

use LMWF\Form\Enum\InvalidUploadCode;

/**
 * An uploaded file that could not be saved because of its content or size. It
 * is refused by the validator of StringModel.
 */
final readonly class InvalidUploadedFile
{
    /**
     * @param string $clientFilename The filename given by the user, which can
     * be anything.
     */
    public function __construct(
        public InvalidUploadCode $code,
        public string $clientFilename,
    ) {
    }
}
