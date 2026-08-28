<?php

declare(strict_types=1);

namespace QSystem3\Service;

use RuntimeException;

final class ProcedureCaseRateCatalog
{
    private ?array $procedures = null;

    public function __construct(private readonly string $catalogPath)
    {
    }

    public function search(string $query, int $limit = 20): array
    {
        $query = trim((string)preg_replace('/\s+/u', ' ', $query));
        if (mb_strlen($query) < 2) return [];
        $terms = array_values(array_filter(explode(' ', mb_strtolower($query))));
        $matches = [];
        foreach ($this->all() as $procedure) {
            $haystack = mb_strtolower((string)$procedure['rvs_code'] . ' ' . (string)$procedure['description']);
            foreach ($terms as $term) if (!str_contains($haystack, $term)) continue 2;
            $matches[] = $procedure;
            if (count($matches) >= max(1, min(50, $limit))) break;
        }
        return $matches;
    }

    private function all(): array
    {
        if ($this->procedures !== null) return $this->procedures;
        $json = is_readable($this->catalogPath) ? file_get_contents($this->catalogPath) : false;
        if (!is_string($json)) throw new RuntimeException('Procedure case-rate catalog is unavailable.');
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded['procedures'] ?? null)) throw new RuntimeException('Procedure case-rate catalog is invalid.');
        return $this->procedures = $decoded['procedures'];
    }
}
