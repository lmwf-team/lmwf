<?php

declare(strict_types=1);

namespace LMWF\Form\Transformer;

use LMWF\Form\Struct\FormIssue;

final readonly class StringTransformer extends AbstractStringTransformer implements IFormTransformer
{
    #[\Override]
    public function transformSubmittedData(array $parsedPayload, array $uploadedFiles): null|string|FormIssue
    {
        return parent::extractTextInput($parsedPayload);
    }
}
