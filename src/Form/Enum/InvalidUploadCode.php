<?php

declare(strict_types=1);

namespace LMWF\Form\Enum;

enum InvalidUploadCode
{
    case NotAnImage;
    case PartiallyUploaded;

    /** The size of the file, or the width or height of the image. */
    case TooBig;
}
