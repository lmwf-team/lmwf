<?php

declare(strict_types=1);

namespace LMWF\Http\Routing;

use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\Http\Enum\FormatErr;
use Psr\Container\ContainerInterface;
use LMWF\Repo\IRepo;
use UnexpectedValueException;

final readonly class EntPageTitleFormatter
{
    public function __construct(
        private ContainerInterface $container,
    ) {
    }

    /**
     * @param class-string<IRepo> $repoFqcn
     * @return string|FormatErr An error if the entity does not exist, as its ID
     * comes from the URL. Any other problem is a mistake in the format, and
     * throws an exception.
     */
    public function format(string $formatStr, string $entId, string $repoFqcn): string|FormatErr
    {
        $ent = $this->container->get($repoFqcn)->find($entId);
        if (null === $ent) {
            return FormatErr::EntNotFound;
        }

        return preg_replace_callback(
            '/{{ ([a-z](?:[a-z_]*[a-z])?) }}/',
            // The name of the property begins with a letter, so it is not a
            // decimal integer.
            // @phpstan-ignore argument.type
            fn (array $matches): string => $ent->getString($matches[1]),
            $formatStr,
        ) ?? throw new UnexpectedValueException(
            "Could not process the title format '$formatStr': " . preg_last_error_msg() . '.',
            ExceptionCode::HTTP_ROUTING_ENTPAGETITLEFORMATTER_FORMAT_FAILED->value,
        );
    }
}
