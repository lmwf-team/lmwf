<?php

declare(strict_types=1);

namespace LMWF\Http\DataStructures;

use LMWF\Repo\IRepo;

/**
 * Title of a page about an entity, built from the entity's properties.
 */
final readonly class EntTitle
{
    /**
     * @param class-string<IRepo> $repoFqcn The repository to fetch the entity
     * from. The entity's ID is the last segment of the route's path.
     * @param string $format The title, in which "{{ property_name }}" is
     * replaced with the value of the entity's property.
     */
    public function __construct(
        public string $repoFqcn,
        public string $format,
    ) {
    }
}
