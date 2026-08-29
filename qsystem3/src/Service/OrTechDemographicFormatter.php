<?php

declare(strict_types=1);

namespace QSystem3\Service;

final class OrTechDemographicFormatter
{
    public function name(array $record): string
    {
        $first = trim((string)($record['fname'] ?? ''));
        $middle = trim((string)($record['mname'] ?? ''));
        $last = trim((string)($record['lname'] ?? ''));
        $middleInitial = $middle === '' ? '' : mb_strtoupper(mb_substr($middle, 0, 1)) . '.';
        return trim(implode(' ', array_filter([$first, $middleInitial, $last], static fn(string $part): bool => $part !== '')));
    }

    public function ageSex(array $record): string
    {
        $age = trim((string)($record['age'] ?? ''));
        $sex = mb_strtolower(trim((string)($record['sex'] ?? '')));
        $sexCode = match ($sex) {
            'male', 'm' => 'M',
            'female', 'f' => 'F',
            default => $sex === '' ? '' : mb_strtoupper(mb_substr($sex, 0, 1)),
        };
        return $age . ($age !== '' && $sexCode !== '' ? '/' : '') . $sexCode;
    }

    public function civilStatus(array $record): string
    {
        $status = mb_strtolower(trim((string)($record['marital_status'] ?? '')));
        return match ($status) {
            'single', 's' => 'S',
            'married', 'm' => 'M',
            'divorced', 'd' => 'D',
            'widow', 'widowed', 'w' => 'W',
            'separated', 'sep' => 'SEP',
            'domestic partner', 'partnered', 'dp' => 'DP',
            'annulled', 'a' => 'A',
            'unknown', 'u' => 'U',
            default => $status === '' ? '' : mb_strtoupper(mb_substr($status, 0, 1)),
        };
    }
}
