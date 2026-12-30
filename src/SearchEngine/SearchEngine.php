<?php

declare(strict_types=1);

namespace LMWF\SearchEngine;

final readonly class SearchEngine
{
    /**
     * @param array<string, mixed> $result Only the strings are searched.
     * @param list<Searchable> $searchables
     * @return float 0 if nothing matches, or if the query has no keywords.
     */
    public function rankResult(
        SearchQuery $query,
        array $result,
        array $searchables,
    ): float {
        $totalLength = $query->getTotalLength();
        if (0 === $totalLength) {
            return .0;
        }

        $rank = .0;
        foreach ($searchables as $s) {
            if (key_exists($s->name, $result) && is_string($result[$s->name])) {
                $k = 0;
                foreach ($query->getKeywords() as $kw) {
                    if (false !== stripos($result[$s->name], $kw)) {
                        $k += mb_strlen($kw);
                    }
                }
                $ratio = $k / $totalLength;
                $rank += (exp($ratio ** 2) - 1) / (exp(1) - 1) * $s->importance;
            }
        }
        return $rank;
    }
}
