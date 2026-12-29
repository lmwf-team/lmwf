<?php

declare(strict_types=1);

namespace LMWF\Form\Enum;

use LMWF\ErrorHandling\Enum\ExceptionCode;
use OutOfBoundsException;

enum FormFieldType: string
{
    case Checkbox = 'checkbox';
    case Date = 'date';
    case Img = 'img';
    case Int = 'int';
    case Pwd = 'password';
    case Text = 'text';
    case Textarea = 'textarea';

    public static function fromString(string $value): self
    {
        foreach (self::cases() as $case) {
            if ($value === $case->value) {
                return $case;
            }
        }
        throw new OutOfBoundsException(
            "Cannot find field type matching '$value'.",
            ExceptionCode::FORM_ENUM_FORMFIELDTYPE_UNKNOWN_TYPE->value,
        );
    }
}
