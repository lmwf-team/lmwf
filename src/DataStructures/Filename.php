<?php

declare(strict_types=1);

namespace LMWF\DataStructures;

use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use Stringable;
use UnexpectedValueException;

/**
 * Valid filename with a restrictive set of caracters allowed.
 */
final readonly class Filename implements Stringable
{
    const string ALLOWED_SEPS = '-';
    const string ALLOWED_LETTERS = 'abcdefghijklmnopqrstuvwxyz0123456789';

    /**
     * Leaves room for a suffix and the extension, as most file systems limit
     * filenames to 255 bytes.
     */
    const int CLIENT_BASENAME_MAX_LENGTH = 200;

    const string CLIENT_BASENAME_DEFAULT = 'untitled';

    public function __construct(
        public string $basename,
        public string $ext,
    ) {
        if (false === $this->isPartCorrect($ext, allowSep: false)) {
            throw new InvalidArgumentException(
                "Extension \"$ext\" of file with base \"$basename\" is not valid.",
                ExceptionCode::DATASTRUCTURES_FILENAME_INVALID_EXTENSION->value,
            );
        }
        if (false === $this->isPartCorrect($basename, allowSep: true)) {
            throw new InvalidArgumentException(
                "Base name \"$basename\" of file with extension \"$ext\" is not valid.",
                ExceptionCode::DATASTRUCTURES_FILENAME_INVALID_BASENAME->value,
            );
        }
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->getFilename();
    }

    /**
     * Create a valid filename from the one given by a user, which can be
     * anything. Its extension is ignored, as it cannot be trusted.
     */
    public static function fromClientFilename(string $clientFilename, string $ext): self
    {
        $dotPos = strrpos($clientFilename, '.');
        $clientBasename = false === $dotPos ? $clientFilename : substr($clientFilename, 0, $dotPos);
        $basename = trim(
            substr(Slug::transform(str_replace('.', '-', $clientBasename)), 0, self::CLIENT_BASENAME_MAX_LENGTH),
            self::ALLOWED_SEPS,
        );

        return new self('' === $basename ? self::CLIENT_BASENAME_DEFAULT : $basename, $ext);
    }

    public static function fromString(string $filename, bool $transform = false): self
    {
        $parts = explode('.', $filename);
        $nParts = count($parts);
        if ($nParts !== 2) {
            throw new UnexpectedValueException(
                'There should be exactly one dot in the filename (preceding the extension).',
                ExceptionCode::DATASTRUCTURES_FILENAME_NOT_EXACTLY_ONE_DOT->value,
            );
        }
        if ($transform) {
            $parts = array_map(fn ($value) => Slug::transform($value), $parts);
        }

        return new self($parts[0], $parts[1]);
    }

    /**
     * @return ?self Null if the filename is not valid.
     */
    public static function tryFromString(string $filename): ?self
    {
        try {
            return self::fromString($filename);
        } catch (InvalidArgumentException | UnexpectedValueException) {
            return null;
        }
    }

    public function getFilename(): string
    {
        return "{$this->basename}.{$this->ext}";
    }

    public function isPartCorrect(string $part, bool $allowSep): bool
    {
        if ($allowSep) {
            if (1 === strspn($part, self::ALLOWED_SEPS, length: 1) || 1 === strspn($part, self::ALLOWED_SEPS, offset: -1)) {
                return false;
            }
        }
        return true === mb_check_encoding($part, 'ascii') && strlen($part) === strspn($part, $allowSep ? self::ALLOWED_LETTERS . self::ALLOWED_SEPS : self::ALLOWED_LETTERS);
    }

    public function withBasename(string $basename): self
    {
        return clone($this, [
            'basename' => $basename,
        ]);
    }

    public function withExt(string $ext): self
    {
        return clone($this, [
            'ext' => $ext,
        ]);
    }
}
