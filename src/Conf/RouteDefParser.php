<?php

declare(strict_types=1);

namespace LMWF\Conf;

use InvalidArgumentException;
use LMWF\Http\DataStructures\Access;
use LMWF\Http\DataStructures\EntTitle;
use LMWF\Http\DataStructures\Inherit;
use LMWF\Http\DataStructures\PageConf;
use LMWF\Http\DataStructures\RootRouteDef;
use LMWF\Http\DataStructures\RouteDef;
use LMWF\Conf\Http\UnauthorizedAttributeConfException;
use LMWF\DataStructures\AppObject;
use LMWF\DataStructures\ImmutableArray;
use LMWF\ErrorHandling\ExceptionCode;
use LMWF\Http\Controller\IRoutedController;
use LMWF\Repo\IRepo;
use UnexpectedValueException;

final readonly class RouteDefParser
{
    const bool DFT_IS_INDEXED = true;
    const bool DFT_IS_IN_HIERARCHY = true;
    const string FQCN_KN = 'fqcn';
    const string IS_IN_HIERARCHY_KN = 'inHierarchy';
    const string IS_INDEXED_KN = 'indexed';
    const string PAGE_CONTROLLER_FQCN_KN = 'fqcn';
    const string PAGE_ENT_REPO_FQCN_KN = 'repoFqcn';
    const string PAGE_KN = 'page';
    const string PAGE_TITLE_KN = 'title';
    const string PAGE_TYPE_ENT_VAL = 'ent';
    const string PAGE_TYPE_KN = 'type';
    const string PARAMS_KN = 'params';
    const string ROLES_KN = 'roles';
    const string ROUTES_KN = 'routes';
    const array ALL_KNS = [
        self::FQCN_KN,
        self::IS_IN_HIERARCHY_KN,
        self::IS_INDEXED_KN,
        self::PAGE_CONTROLLER_FQCN_KN,
        self::PAGE_ENT_REPO_FQCN_KN,
        self::PAGE_KN,
        self::PAGE_TITLE_KN,
        self::PAGE_TYPE_ENT_VAL,
        self::PAGE_TYPE_KN,
        self::PARAMS_KN,
        self::ROLES_KN,
        self::ROUTES_KN,
    ];

    /**
     * @param AppObject<mixed> $route The JSON-decoded root route as an associative array.
     */
    public function parse(AppObject $route): RootRouteDef
    {
        $this->checkKeys($route);

        $pageConfs = $this->parsePageConf($route);
        if (count($pageConfs) > 1) {
            throw new InvalidArgumentException(
                'The root route cannot accept parameters.',
                ExceptionCode::HTTP_ROUTING_ROUTE_ROOT_ROUTE_ACCEPTS_PARAMS->value,
            );
        }

        return new RootRouteDef(
            $this->parseRoles($route),
            $route->getBoolOrNull(self::IS_INDEXED_KN) ?? self::DFT_IS_INDEXED,
            $route->getBoolOrNull(self::IS_IN_HIERARCHY_KN) ?? self::DFT_IS_IN_HIERARCHY,
            $pageConfs[0] ?? null,
            $this->parseChildren($route),
        );
    }

    /**
     * @param AppObject<mixed> $route
     */
    private function parseSubRoute(AppObject $route): RouteDef
    {
        $this->checkKeys($route);

        $pageConfs = $this->parsePageConf($route);

        return new RouteDef(
            $pageConfs[0] ?? null,
            array_slice($pageConfs, 1),
            $this->parseChildren($route),
            $route->hasKey(self::ROLES_KN) ? $this->parseRoles($route) : Inherit::FromParent,
            $route->getBoolOrNull(self::IS_INDEXED_KN) ?? Inherit::FromParent,
            $route->getBoolOrNull(self::IS_IN_HIERARCHY_KN) ?? Inherit::FromParent,
        );
    }

    /**
     * Checks there are no unknown keys.
     *
     * @param AppObject<mixed> $route
     */
    private function checkKeys(AppObject $route): void
    {
        foreach ($route as $key => $_) {
            if (!in_array($key, self::ALL_KNS, strict: true)) {
                throw new UnauthorizedAttributeConfException($key);
            }
        }
    }

    /**
     * @param AppObject<mixed> $route
     * @return non-empty-list<string>|Access An empty list of roles means the
     * route is public.
     */
    private function parseRoles(AppObject $route): array|Access
    {
        $roles = [];
        foreach ($route->getAppList(self::ROLES_KN) as $role) {
            if (!is_string($role)) {
                // @todo Test, add code
                throw new UnexpectedValueException("Route definition adds a role which is not a valid string.");
            }
            $roles[] = $role;
        }
        return [] === $roles ? Access::Public : $roles;
    }

    /**
     * @param AppObject<mixed> $route
     * @return array<string, RouteDef>
     */
    private function parseChildren(AppObject $route): array
    {
        $children = [];
        if ($route->hasKey(self::ROUTES_KN)) {
            foreach ($route->getAppObject(self::ROUTES_KN) as $seg => $subRoute) {
                if (!$subRoute instanceof ImmutableArray) {
                    // @todo Test
                    throw new UnexpectedValueException('SubRoute configuration is expected to be an AppObject or an empty ImmutableArray.');
                } elseif (!$subRoute instanceof AppObject) {
                    if (0 !== $subRoute->count()) {
                        // @todo Test
                        throw new UnexpectedValueException('SubRoute configuration is expected to be an AppObject if not empty.');
                    }
                    $children[$seg] = new RouteDef();
                } else {
                    $children[$seg] = $this->parseSubRoute($subRoute);
                }
            }
        }
        return $children;
    }

    /**
     * @template T of object
     * @param string $toParse
     * @param class-string<T> $baseFqcn
     * @return class-string<T>
     */
    private function parseFqcn(string $toParse, string $baseFqcn): string
    {
        $toParse = str_replace('.', '\\', $toParse);
        if (!class_exists($toParse) || !is_subclass_of($toParse, $baseFqcn)) {
            // @todo Test, add code.
            throw new UnexpectedValueException("The route definition defined a FQCN with value '$toParse' but it is either not a FQCN of an existing class, not a FQCN at all, or the FQCN of a class that does not implement $baseFqcn.");
        }
        return $toParse;
    }

    /**
     * @param AppObject<mixed> $routeDefData
     * @return list<null|PageConf>
     */
    private function parsePageConf(AppObject $routeDefData): array
    {
        if (!$routeDefData->hasKey(self::PAGE_KN)) {
            return [];
        }

        $pageConfs = [];
        foreach ($routeDefData->getAppList(self::PAGE_KN) as $conf) {
            if (null === $conf) {
                $pageConfs[] = null;
                continue;
            } elseif (!$conf instanceof AppObject) {
                // @todo Test, add code
                throw new InvalidArgumentException('A page configuration must be null or an object.');
            }

            $title = $conf->getString(self::PAGE_TITLE_KN);
            $pageConfs[] = new PageConf(
                $this->parseFqcn($conf->getString(self::PAGE_CONTROLLER_FQCN_KN), IRoutedController::class),
                $conf->hasKey(self::PAGE_ENT_REPO_FQCN_KN) ?
                    new EntTitle($conf->getFqcn(self::PAGE_ENT_REPO_FQCN_KN, IRepo::class, convertDotsToBackslashes: true), $title) :
                    $title,
            );
        }
        return $pageConfs;
    }
}
