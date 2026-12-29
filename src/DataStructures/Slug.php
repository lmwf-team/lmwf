<?php

declare(strict_types=1);

namespace LMWF\DataStructures;

use LMWF\ErrorHandling\Enum\ExceptionCode;
use Stringable;
use UnexpectedValueException;
use voku\helper\ASCII;

/**
 * @todo Add tests with some sort of fuzzing.
 * @todo Do not use dependency?
 * @todo web namespace?
 */
final readonly class Slug implements Stringable
{
    public const int SLUG_MAX_LENGTH = 255;

    public const int SLUG_MIN_LENGTH = 1;

    public const string SLUG_REGEX = '^(([a-z0-9])-?)*(?2)+$';

    private string $value;

    public function __construct(string $value, bool $transform = false, bool $allowEmpty = false)
    {
        if ($transform) {
            $this->value = self::transform($value);
        } else {
            $this->value = $value;
        }
        if (!$allowEmpty && (0 === strlen($this->value) || 1 !== preg_match('/' . self::SLUG_REGEX . '/', $this->value))) {
            throw new UnexpectedValueException(
                "'{$this->value}' is not a valid slug.",
                ExceptionCode::DATASTRUCTURES_SLUG_INVALID->value,
            );
        }
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * @return string A valid slug, or an empty string if the value has no
     * character that can be used in a slug (e.g. only punctuation).
     */
    public static function transform(string $value): string
    {
        // The slug can be cut just after a hyphen, which would be invalid.
        return rtrim(substr(ASCII::to_slugify($value, language: 'fr'), 0, self::SLUG_MAX_LENGTH), '-');
    }
}
