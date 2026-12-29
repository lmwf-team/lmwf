<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use LMWF\Form\Struct\FormIssue;
use LMWF\Form\Struct\InvalidInt;

final readonly class IntTransformer extends AbstractStringTransformer implements IFormTransformer
{
    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): null|int|FormIssue|InvalidInt
    {
        $submittedStr = parent::extractTextInput($parsedPayload);
        if (!is_string($submittedStr)) {
            return $submittedStr;
        }
        // A float if it has decimals or if it is too big.
        $number = is_numeric($submittedStr) ? $submittedStr + 0 : null;
        return is_int($number) ? $number : new InvalidInt($submittedStr);
    }
}
