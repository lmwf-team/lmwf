<?php

declare(strict_types=1);

namespace LMWF\Constraint\Factory;

use LMWF\Constraint\Struct\IUploadedImageConstraint;
use LMWF\Constraint\Struct\UploadedImageConstraint;
use LMWF\Constraint\Struct\StringModel;

final readonly class UploadedImageModelFactory
{
    public function getModel(bool $isNullable = false): StringModel
    {
        return new StringModel(
            upperLimit: IUploadedImageConstraint::FILENAME_MAX_LENGTH,
            regex: IUploadedImageConstraint::FILENAME_REGEX,
            isNullable: $isNullable,
            uploadedImageConstraint: new UploadedImageConstraint(),
        );
    }
}
