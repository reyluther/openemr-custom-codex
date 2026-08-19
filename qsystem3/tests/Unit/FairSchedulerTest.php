<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use QSystem3\Domain\PriorityClass;
use QSystem3\Scheduling\FairScheduler;
use QSystem3\Scheduling\SchedulerState;

final class FairSchedulerTest extends TestCase
{
    private FairScheduler $scheduler;
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->scheduler = new FairScheduler();
        $this->now = new DateTimeImmutable('2026-08-19 12:00:00');
    }

    public function testWeightedRoundRobinInterleavesAllClasses(): void
    {
        $candidates = $this->candidates(1, 3, 5);
        $state = new SchedulerState();
        $classes = [];
        for ($i = 0; $i < 6; $i++) {
            $result = $this->scheduler->selectNext($candidates, $state, $this->now, maximumWaitSeconds: 999999);
            $classes[] = $result['patient']->priorityClass;
            $state = $result['state'];
        }

        self::assertSame([
            PriorityClass::LAB_XRAY_RETURNED,
            PriorityClass::LAB_XRAY_RETURNED,
            PriorityClass::LAB_XRAY_RETURNED,
            PriorityClass::SENIOR,
            PriorityClass::SENIOR,
            PriorityClass::REGULAR,
        ], $classes);
    }

    public function testEmptyClassesAreSkipped(): void
    {
        $result = $this->scheduler->selectNext(
            $this->candidates(0, 0, 2),
            new SchedulerState(),
            $this->now,
            maximumWaitSeconds: 999999
        );

        self::assertSame(PriorityClass::REGULAR, $result['patient']->priorityClass);
    }

    public function testOnlyRegularPatientsAreFifo(): void
    {
        $result = $this->scheduler->selectNext(
            $this->candidates(0, 0, 3),
            new SchedulerState(),
            $this->now,
            maximumWaitSeconds: 999999
        );

        self::assertSame(201, $result['patient']->queueId);
    }

    public function testMaximumWaitSafeguardPreventsRegularStarvation(): void
    {
        $candidates = [
            ['queue_id' => 1, 'priority_class' => PriorityClass::LAB_XRAY_RETURNED, 'enqueued_at' => '2026-08-19 11:59:00'],
            ['queue_id' => 2, 'priority_class' => PriorityClass::REGULAR, 'enqueued_at' => '2026-08-19 10:00:00'],
        ];
        $result = $this->scheduler->selectNext($candidates, new SchedulerState(), $this->now, maximumWaitSeconds: 3600);

        self::assertSame(2, $result['patient']->queueId);
    }

    public function testSustainedSpecialPriorityStillAdvancesRegularClass(): void
    {
        $candidates = $this->candidates(10, 10, 1);
        $state = new SchedulerState();
        $selected = [];
        for ($i = 0; $i < 6; $i++) {
            $result = $this->scheduler->selectNext($candidates, $state, $this->now, maximumWaitSeconds: 999999);
            $selected[] = $result['patient']->priorityClass;
            $state = $result['state'];
        }

        self::assertContains(PriorityClass::REGULAR, $selected);
    }

    public function testSameClassOrderingUsesQueueIdAsTieBreaker(): void
    {
        $candidates = [
            ['queue_id' => 20, 'priority_class' => PriorityClass::REGULAR, 'enqueued_at' => '2026-08-19 11:00:00'],
            ['queue_id' => 10, 'priority_class' => PriorityClass::REGULAR, 'enqueued_at' => '2026-08-19 11:00:00'],
        ];
        $result = $this->scheduler->selectNext($candidates, new SchedulerState(), $this->now, maximumWaitSeconds: 999999);

        self::assertSame(10, $result['patient']->queueId);
    }

    public function testPersistedCursorContinuesAfterRequestRestart(): void
    {
        $candidates = $this->candidates(1, 1, 1);
        $first = $this->scheduler->selectNext($candidates, new SchedulerState(), $this->now, maximumWaitSeconds: 999999);
        $second = $this->scheduler->selectNext($candidates, $first['state'], $this->now, maximumWaitSeconds: 999999);

        self::assertNotSame($first['state']->cursor, $second['state']->cursor);
    }

    public function testInvalidWeightsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->scheduler->selectNext([], new SchedulerState(), $this->now, [
            PriorityClass::LAB_XRAY_RETURNED => 0,
            PriorityClass::SENIOR => 2,
            PriorityClass::REGULAR => 1,
        ]);
    }

    public function testExcessiveWeightsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->scheduler->selectNext([], new SchedulerState(), $this->now, [
            PriorityClass::LAB_XRAY_RETURNED => 101,
            PriorityClass::SENIOR => 2,
            PriorityClass::REGULAR => 1,
        ]);
    }

    public function testDuplicateCandidateIdsAreRejected(): void
    {
        $candidate = ['queue_id' => 1, 'priority_class' => PriorityClass::REGULAR, 'enqueued_at' => '2026-08-19 11:00:00'];
        $this->expectException(\InvalidArgumentException::class);
        $this->scheduler->selectNext([$candidate, $candidate], new SchedulerState(), $this->now);
    }

    public function testMaximumWaitBoundaryIsInclusive(): void
    {
        $result = $this->scheduler->selectNext([
            ['queue_id' => 1, 'priority_class' => PriorityClass::REGULAR, 'enqueued_at' => '2026-08-19 11:00:00'],
            ['queue_id' => 2, 'priority_class' => PriorityClass::LAB_XRAY_RETURNED, 'enqueued_at' => '2026-08-19 11:59:00'],
        ], new SchedulerState(), $this->now, maximumWaitSeconds: 3600);

        self::assertSame(1, $result['patient']->queueId);
    }

    public function testLabReturnRemainsHighestWhenAlsoSenior(): void
    {
        self::assertSame(
            PriorityClass::LAB_XRAY_RETURNED,
            PriorityClass::fromPatient('1940-01-01', true, $this->now)
        );
    }

    /** @return list<array{queue_id:int, priority_class:string, enqueued_at:string}> */
    private function candidates(int $lab, int $senior, int $regular): array
    {
        $items = [];
        for ($i = 1; $i <= $lab; $i++) {
            $items[] = ['queue_id' => $i, 'priority_class' => PriorityClass::LAB_XRAY_RETURNED, 'enqueued_at' => '2026-08-19 11:0' . min($i, 9) . ':00'];
        }
        for ($i = 1; $i <= $senior; $i++) {
            $items[] = ['queue_id' => 100 + $i, 'priority_class' => PriorityClass::SENIOR, 'enqueued_at' => '2026-08-19 11:1' . min($i, 9) . ':00'];
        }
        for ($i = 1; $i <= $regular; $i++) {
            $items[] = ['queue_id' => 200 + $i, 'priority_class' => PriorityClass::REGULAR, 'enqueued_at' => '2026-08-19 11:2' . min($i, 9) . ':00'];
        }
        return $items;
    }
}
