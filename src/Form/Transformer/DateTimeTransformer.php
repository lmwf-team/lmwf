<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use DateMalformedStringException;
use DateTimeImmutable;
use LMWF\Form\Struct\InvalidDateTime;

final class DateTimeTransformer extends AbstractStringTransformer implements IFormTransformer
{
    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): null|DateTimeImmutable|InvalidDateTime
    {
        $submittedStr = parent::extractTextInput($parsedPayload);
        if (null === $submittedStr) {
            return null;
        }
        try {
            return new DateTimeImmutable($submittedStr);
        } catch (DateMalformedStringException) {
            return new InvalidDateTime($submittedStr);
        }
    }
}
