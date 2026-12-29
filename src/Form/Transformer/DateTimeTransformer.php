<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use DateMalformedStringException;
use DateTimeImmutable;
use LMWF\Form\Struct\FormIssue;
use LMWF\Form\Struct\InvalidDateTime;

final readonly class DateTimeTransformer extends AbstractStringTransformer implements IFormTransformer
{
    /**
     * MySQL and MariaDB cannot store the years after this one.
     */
    private const int YEAR_MAX = 9999;

    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): null|DateTimeImmutable|FormIssue|InvalidDateTime
    {
        $submittedStr = parent::extractTextInput($parsedPayload);
        if (!is_string($submittedStr)) {
            return $submittedStr;
        }
        try {
            $date = new DateTimeImmutable($submittedStr);
        } catch (DateMalformedStringException) {
            return new InvalidDateTime($submittedStr);
        }
        $year = (int) $date->format('Y');
        return $year >= 0 && $year <= self::YEAR_MAX ? $date : new InvalidDateTime($submittedStr);
    }
}
