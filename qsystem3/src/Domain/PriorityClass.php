<?php

declare(strict_types=1);

namespace QSystem3\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

final class PriorityClass
{
    public const LAB_XRAY_RETURNED = 'lab_xray_returned';
    public const SENIOR = 'senior';
    public const REGULAR = 'regular';

    /** @var array<string, int> */
    public const DEFAULT_WEIGHTS = [
        self::LAB_XRAY_RETURNED => 3,
        self::SENIOR => 2,
        self::REGULAR => 1,
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::DEFAULT_WEIGHTS);
    }

    public static function fromPatient(?string $dateOfBirth, bool $returnedFromLabXray, DateTimeImmutable $queueDate): string
    {
        if ($returnedFromLabXray) {
            return self::LAB_XRAY_RETURNED;
        }

        if ($dateOfBirth !== null && self::ageOn($dateOfBirth, $queueDate) >= 60) {
            return self::SENIOR;
        }

        return self::REGULAR;
    }

    public static function ageOn(string $dateOfBirth, DateTimeImmutable $date): int
    {
        try {
            $birth = new DateTimeImmutable($dateOfBirth);
        } catch (\Exception $exception) {
            throw new InvalidArgumentException('Invalid date of birth.', 0, $exception);
        }

        if ($birth > $date) {
            throw new InvalidArgumentException('Date of birth cannot be in the future.');
        }

        return $birth->diff($date)->y;
    }
}
