<?php

declare(strict_types=1);

namespace QSystem3\Service;

final class ProviderNameFormatter
{
    public function format(array $record): string
    {
        $first = trim((string)($record['provider_fname'] ?? ''));
        $middle = trim((string)($record['provider_mname'] ?? ''));
        $last = trim((string)($record['provider_lname'] ?? ''));
        $middleInitial = $middle === '' ? '' : mb_strtoupper(mb_substr($middle, 0, 1)) . '.';
        $name = trim(implode(' ', array_filter([$first, $middleInitial, $last], static fn(string $part): bool => $part !== '')));
        return $name === '' ? '' : $name . ',MD';
    }
}
