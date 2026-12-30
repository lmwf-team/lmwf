<?php

declare(strict_types=1);

namespace LMWF\Http\Struct;

use BadMethodCallException;
use DomainException;
use InvalidArgumentException;
use LMWF\ErrorHandling\Enum\ExceptionCode;
use LMWF\ErrorHandling\UnexpectedValueTypeException;
use LMWF\Http\Enum\Access;
use LMWF\Http\Enum\Inherit;
use LMWF\Http\Security\IRole;
use OutOfBoundsException;

/**
 * Convenience class representing a RouteDefinition instantiation, i.e. a couple
 * (RouteDef, path).
 *
 * As it is static, it makes sure on creation that its properties are
 * consistent.
 *
 * The root route is the parent of all routes in the context of any request. It
 * sets shared roles, but cannot be associated with a controller.
 * As the path of any request starts with '/' (even '' as it is equivalent to
 * '/'), and as a path segment is defined as each URL-decoded segment of the
 * absolute path split by (before being decoded) forward slash, then the first
 * path segment of any request is '', which matches the root route.
 * The home route is the root route's child (assuming it is a parent route) with
 * the key '', assuming it is defined.
 *
 * Unlike RouteDef-s, a Route only knows about its direct parent, and
 * not about its child routes.
 * @todo Remove def from its properties?
 */
final readonly class Route
{
    /**
     * @var int<0, max>
     */
    public int $nParams;

    /**
     * @var int<0, max> Maximum number of params allowed by the definition.
     */
    public int $nParamsMax;

    /**
     * @var string $path Absolute HTTP path. If the route is the root route, an
     * empty path. Never a single slash as the root route cannot accept
     * parameters and cannot have a child with an empty seg.
     */
    public string $path;

    /**
     * @var non-empty-list<IRole>|Access $roles Roles allowed to access the
     * route, inheritance being resolved.
     */
    public array|Access $roles;

    public bool $isIndexed;

    public bool $isInHierarchy;

    public ?PageConf $pageConf;

    /**
     * @param RouteDef $def The associated route definition.
     * @param list<string> $params the associated path segments of the path
     * that instantiated the current route. For a parameterised route, only the
     * segments corresponding to the arguments are passed.
     * @todo PathSegList?
     */
    public function __construct(
        public RouteDef $def,
        public ?Route $parent,
        public string $seg,
        public array $params = [],
    ) {
        if (!array_is_list($params)) {
            // @Todo Add code and message, test.
            throw new InvalidArgumentException(
                'The route parameters must be a list.',
                ExceptionCode::HTTP_STRUCT_ROUTE_PARAMS_ARE_NOT_A_LIST->value,
            );
        }

        if (count($params) > count($def->params)) {
            // @todo Test
            // @todo Code
            throw new InvalidArgumentException(
                'Cannot instantiate a route with more parameters than its definition accepts.',
                ExceptionCode::HTTP_STRUCT_ROUTE_TOO_MANY_PARAMS->value,
            );
        }

        // If it is the root route.
        if (null === $this->parent) {
            if ('' !== $this->seg) {
                throw new DomainException(
                    "The root route can only match an empty path segment, but a Route was instantiated with a segment of '{$this->seg}'.",
                    ExceptionCode::HTTP_STRUCT_ROUTE_ROOT_ROUTE_HAS_NON_EMPTY_SEG->value,
                );
            } elseif (key_exists('', $this->def->children)) {
                // The root route cannot have a child with an empty seg. This
                // would conflict with our definition of a route definition
                // which is a partition (in the mathematical sense) of all the
                // paths.
                throw new InvalidArgumentException(
                    'The root route has a direct child with an empty seg.',
                    ExceptionCode::HTTP_STRUCT_ROUTE_ROOT_ROUTE_HAS_CHILD_WITH_EMPTY_SEG->value,
                );
            } elseif ([] !== $def->params) {
                throw new InvalidArgumentException(
                    "Route instantiated with a route definition that accepts up to {$def->getNParamsMax()} route parameters. However, the root route cannot accept parameters. This is because it could then match the path '/', which is ambiguous with the default path for the root route with no parameters.",
                    ExceptionCode::HTTP_STRUCT_ROUTE_ROOT_ROUTE_ACCEPTS_PARAMS->value,
                );
            }
        } elseif (null !== $parent) {
            if (!in_array($seg, array_keys($parent->def->children), strict: true)) {
                if (!in_array('*', array_keys($parent->def->children), strict: true)) {
                    // @todo Test, add code.
                    throw new InvalidArgumentException(
                        "Definition of route parent does not define any child for the segment '$seg'.",
                        ExceptionCode::HTTP_STRUCT_ROUTE_PARENT_HAS_NO_CHILD_WITH_SEG->value,
                    );
                }
            } elseif ($parent->def->children[$seg] !== $def) {
                // @todo Test, add code.
                throw new InvalidArgumentException(
                    "Definition of route parent has child for segment '$seg' but it differs from the route definition.",
                    ExceptionCode::HTTP_STRUCT_ROUTE_PARENT_HAS_OTHER_CHILD_WITH_SEG->value,
                );
            }
        }

        // @todo Check params is a list
        foreach ($params as $i => $param) {
            // @todo Check it is actually a segment
            if (!is_string($param)) {
                // @todo Test exception is thrown
                throw new UnexpectedValueTypeException(
                    'string',
                    $param,
                    ExceptionCode::HTTP_STRUCT_ROUTE_PARAM_IS_NOT_STRING->value,
                    messageFmt: 'Route parameters are path segments, meaning they must be string, but param ' . $i . ' is %2$s.',
                );
            }
        }

        $this->nParams = count($params);
        $this->nParamsMax = count($def->params);
        $this->pageConf = [] === $params ? $def->noParamConf : $def->params[$this->nParams - 1];
        $this->path = null === $this->parent ? '' : $this->parent->path . '/' . $this->seg . ([] === $params ? '' : '/' . implode('/', $this->params));

        $this->roles = $def->roles instanceof Inherit ? $this->getParentOrThrow()->roles : $def->roles;
        $this->isIndexed = $def->isIndexed instanceof Inherit ? $this->getParentOrThrow()->isIndexed : $def->isIndexed;
        $this->isInHierarchy = $def->isInHierarchy instanceof Inherit ? $this->getParentOrThrow()->isInHierarchy : $def->isInHierarchy;
    }

    /**
     * @param int<0, max> $index
     * @return ?string the parameter from the given array at the given index, or null if
     * the index is beyond the array's range.
     */
    public function getParamOrNull(int $index): ?string
    {
        if ($index >= $this->nParamsMax) {
            throw new OutOfBoundsException(
                "Definition of route with segment '{$this->seg}' does not allow more than {$this->nParamsMax} parameters, but an attempt was made to access parameter #$index.",
                ExceptionCode::HTTP_STRUCT_ROUTE_PARAM_INDEX_TOO_HIGH->value,
            );
        }
        if ($index >= count($this->params)) {
            return null;
        }
        return $this->params[$index];
    }

    /**
     * Return true if both routes share the same route definition tree.
     *
     * This means that their definition is the same RouteDefinition INSTANCE,
     * that their parent, if defined, is equal by this method's standards, and
     * that other properties are strictly equal in terms of the data they
     * contain.
     */
    public function isEqual(?Route $route): bool
    {
        if (null === $route) {
            return false;
        } if ($route === $this) {
            return true;
        } elseif ($route->def !== $this->def) {
            return false;
        } elseif ($route->seg !== $this->seg) {
            return false;
        } elseif ((null === $route->parent || null === $this->parent) && $route->parent !== $this->parent) {
            return false;
        } elseif (null !== $route->parent && !$route->parent->isEqual($this->parent)) {
            return false;
        } elseif (null === $route->parent && $route->parent !== $this->parent) {
            return false;
        } elseif ($route->params !== $this->params) {
            return false;
        }

        return true;
    }

    /**
     * For routes that cannot be the root route, such as those of a controller.
     */
    public function getParentOrThrow(): self
    {
        return $this->parent ?? throw new BadMethodCallException(
            'The root route has no parent, so it cannot inherit settings.',
            ExceptionCode::HTTP_STRUCT_ROUTE_ROOT_ROUTE_HAS_NO_PARENT->value,
        );
    }
}
