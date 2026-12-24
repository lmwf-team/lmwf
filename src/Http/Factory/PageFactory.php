<?php

declare(strict_types=1);

namespace LMWF\Http\Factory;

use LMWF\DataStructures\Page;
use LMWF\ErrorHandling\ExceptionCode;
use LMWF\Http\DataStructures\EntTitle;
use LMWF\Http\DataStructures\HttpConf;
use LMWF\Http\Routing\{EntPageTitleFormatter, FormatErr};
use LMWF\Http\Routing\Route;
use UnexpectedValueException;

final readonly class PageFactory
{
    public function __construct(
        private EntPageTitleFormatter $formatter,
        private HttpConf $conf,
    ) {
    }

    /**
     * @return null|Page|PageEntTitleErr The page extracted from the route and
     * its definition, null if the route does not provide a page,
     * or PageEntTitleErr if there was a problem formatting the title for the
     * page when an entity was requested.
     * @todo Find a way to type that return type depends on routedef's pageTitle
     * type.
     */
    public function create(Route $route): null|Page|PageEntTitleErr
    {
        $nParams = $route->nParams;

        if (null === $route->pageConf) {
            return null;
        }

        $mutRoute = $route;
        $nearestPageAncestor = null;
        while (null !== $mutRoute = $mutRoute->parent) {
            // If the current parent route has a page, we save it and break.
            if (null !== $nearestPageAncestor = $this->create($mutRoute)) {
                break;
            }
        }

        if ($nearestPageAncestor instanceof PageEntTitleErr) {
            return $nearestPageAncestor;
        }

        $mutUrl = $this->conf->baseUrl . $route->path;

        $title = $route->pageConf->title;
        if ($title instanceof EntTitle) {
            $entId = 0 === $nParams ? $route->seg : $route->params[$nParams - 1];
            $titleResult = $this->formatter->format($title->format, $entId, $title->repoFqcn);
            if ($titleResult instanceof FormatErr) {
                return new PageEntTitleErr($titleResult);
            }
        } else {
            $titleResult = $title;
        }


        return new Page(
            $nearestPageAncestor,
            $titleResult,
            $mutUrl,
            $route->isIndexed,
            $route->isInHierarchy,
        );
    }
}
