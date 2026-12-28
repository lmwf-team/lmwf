<?php

declare(strict_types=1);

namespace LMWF\Tests\SearchEngine;

use LMWF\SearchEngine\Searchable;
use LMWF\SearchEngine\SearchEngine;
use LMWF\SearchEngine\SearchQuery;
use PHPUnit\Framework\TestCase;

final class SearchEngineTest extends TestCase
{
    public function testQueryWithoutKeywords(): void
    {
        foreach (['', '   ', '?!', '""'] as $query) {
            self::assertSame(.0, $this->rank($query));
        }
    }

    public function testNoMatch(): void
    {
        self::assertSame(.0, $this->rank('unrelated'));
    }

    public function testMatch(): void
    {
        self::assertEqualsWithDelta(1., $this->rank('hello WORLD'), .0001);
    }

    public function testPartialMatchRanksLower(): void
    {
        $rank = $this->rank('hello unrelated');
        self::assertGreaterThan(.0, $rank);
        self::assertLessThan($this->rank('hello world'), $rank);
    }

    private function rank(string $query): float
    {
        return new SearchEngine()->rankResult(
            new SearchQuery($query),
            ['title' => 'Hello world'],
            [new Searchable('title', 1.)],
        );
    }
}
