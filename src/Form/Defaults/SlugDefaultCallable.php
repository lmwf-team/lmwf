<?php

declare(strict_types=1);

namespace LMWF\Form\Defaults;

use LMWF\DataStructures\Slug;
use UnexpectedValueException;

/**
 * @todo Should implement IDefaultCallable<string>
 * @implements IDefaultCallable<mixed>
 */
final readonly class SlugDefaultCallable implements IDefaultCallable
{
    /**
     * @param non-decimal-int-string $slugSourceFieldId
     */
    public function __construct(
        private string $slugSourceFieldId,
    ) {
    }

    /**
     * @return ?string Null if the source field is empty, or if no slug can be
     * created from it (e.g. only punctuation). The validator then refuses it,
     * unless the slug is optional.
     */
    #[\Override]
    public function generateValue(array $formData): ?string
    {
        $slugSourceFieldValue = $formData[$this->slugSourceFieldId];
        if (!is_string($slugSourceFieldValue) && null !== $slugSourceFieldValue) {
            throw new UnexpectedValueException("Slug source field value must either be a string or null.");
        }
        $slug = Slug::transform($slugSourceFieldValue ?? '');
        return '' !== $slug ? $slug : null;
    }
}
