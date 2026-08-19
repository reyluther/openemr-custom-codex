<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use QSystem3\Domain\PriorityClass;

final class PriorityClassTest extends TestCase
{
    public function testReturnedLabPatientHasHighestPriority(): void
    {
        self::assertSame(
            PriorityClass::LAB_XRAY_RETURNED,
            PriorityClass::fromPatient('1940-01-01', true, new DateTimeImmutable('2026-08-19'))
        );
    }

    public function testSeniorIsBasedOnQueueEntryDate(): void
    {
        $date = new DateTimeImmutable('2026-08-19');
        self::assertSame(PriorityClass::SENIOR, PriorityClass::fromPatient('1966-08-19', false, $date));
        self::assertSame(PriorityClass::REGULAR, PriorityClass::fromPatient('1966-08-20', false, $date));
    }
}
