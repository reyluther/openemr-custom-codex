<?php

declare(strict_types=1);

namespace QSystem3\Scheduling;

use DateTimeImmutable;
use InvalidArgumentException;
use QSystem3\Domain\PriorityClass;

final class FairScheduler
{
    private const MAX_WEIGHT = 100;

    /**
     * @param array<string, int> $weights
    * @param list<array{queue_id:int, priority_class:string, enqueued_at:string, state?:string, version?:int}> $candidates
     * @return array{patient:?ScheduledPatient, state:SchedulerState}
     */
    public function selectNext(
        array $candidates,
        SchedulerState $state,
        DateTimeImmutable $now,
        array $weights = PriorityClass::DEFAULT_WEIGHTS,
        int $maximumWaitSeconds = 3600,
        int $agingStepSeconds = 900,
    ): array {
        $this->validateWeights($weights);
        if ($maximumWaitSeconds < 0) {
            throw new InvalidArgumentException('Maximum wait must not be negative.');
        }
        if ($agingStepSeconds < 1) {
            throw new InvalidArgumentException('Aging step must be positive.');
        }

        $byClass = [];
        $seenIds = [];
        foreach ($candidates as $candidate) {
            $queueId = (int)($candidate['queue_id'] ?? 0);
            if ($queueId < 1 || isset($seenIds[$queueId])) {
                throw new InvalidArgumentException('Candidate queue IDs must be unique positive integers.');
            }
            $seenIds[$queueId] = true;
            $class = $candidate['priority_class'] ?? '';
            if (!isset($weights[$class])) {
                throw new InvalidArgumentException('Unknown priority class: ' . $class);
            }
            $byClass[$class][] = new ScheduledPatient(
                $queueId,
                $class,
                (string)$candidate['enqueued_at'],
                (string)($candidate['state'] ?? 'waiting'),
                (int)($candidate['version'] ?? 1)
            );
        }

        foreach ($byClass as &$patients) {
            usort($patients, static function (ScheduledPatient $left, ScheduledPatient $right): int {
                $time = strcmp($left->enqueuedAt, $right->enqueuedAt);
                return $time !== 0 ? $time : $left->queueId <=> $right->queueId;
            });
        }
        unset($patients);

        $overdue = $this->oldestOverdue($byClass, $now, $maximumWaitSeconds, $agingStepSeconds);
        if ($overdue !== null) {
            return [
                'patient' => $overdue,
                'state' => $this->advanceState($state, $weights, $overdue->priorityClass),
            ];
        }

        $cycle = $this->cycle($weights);
        if ($cycle === []) {
            return ['patient' => null, 'state' => $state];
        }

        $length = count($cycle);
        for ($offset = 0; $offset < $length; $offset++) {
            $index = ($state->cursor + $offset) % $length;
            $class = $cycle[$index];
            if (!empty($byClass[$class])) {
                return [
                    'patient' => $byClass[$class][0],
                    'state' => new SchedulerState(($index + 1) % $length),
                ];
            }
        }

        return ['patient' => null, 'state' => $state];
    }

    /** @param array<string, list<ScheduledPatient>> $byClass */
    private function oldestOverdue(array $byClass, DateTimeImmutable $now, int $maximumWaitSeconds, int $agingStepSeconds): ?ScheduledPatient
    {
        $oldest = null;
        $oldestAgeBucket = -1;
        foreach ($byClass as $patients) {
            foreach ($patients as $patient) {
                $enqueued = new DateTimeImmutable($patient->enqueuedAt);
                $waitSeconds = $now->getTimestamp() - $enqueued->getTimestamp();
                if ($waitSeconds < $maximumWaitSeconds) {
                    continue;
                }
                $ageBucket = intdiv(max(0, $waitSeconds), $agingStepSeconds);
                if ($oldest === null || $ageBucket > $oldestAgeBucket ||
                    ($ageBucket === $oldestAgeBucket && ($patient->enqueuedAt < $oldest->enqueuedAt ||
                    ($patient->enqueuedAt === $oldest->enqueuedAt && $patient->queueId < $oldest->queueId)))) {
                    $oldest = $patient;
                    $oldestAgeBucket = $ageBucket;
                }
            }
        }

        return $oldest;
    }

    /** @param array<string, int> $weights */
    private function advanceState(SchedulerState $state, array $weights, string $class): SchedulerState
    {
        $cycle = $this->cycle($weights);
        $length = count($cycle);
        $start = $state->cursor % $length;
        for ($offset = 0; $offset < $length; $offset++) {
            $index = ($start + $offset) % $length;
            if ($cycle[$index] === $class) {
                return new SchedulerState(($index + 1) % $length);
            }
        }

        return $state;
    }

    /** @param array<string, int> $weights */
    private function cycle(array $weights): array
    {
        $cycle = [];
        foreach (PriorityClass::all() as $class) {
            $weight = $weights[$class] ?? 0;
            for ($index = 0; $index < $weight; $index++) {
                $cycle[] = $class;
            }
        }
        return $cycle;
    }

    /** @param array<string, int> $weights */
    private function validateWeights(array $weights): void
    {
        foreach (PriorityClass::all() as $class) {
            if (!isset($weights[$class]) || !is_int($weights[$class]) || $weights[$class] < 1 || $weights[$class] > self::MAX_WEIGHT) {
                throw new InvalidArgumentException('Every priority class needs an integer weight from 1 to 100.');
            }
        }
        if (count(array_diff(array_keys($weights), PriorityClass::all())) > 0) {
            throw new InvalidArgumentException('Unknown priority weight configured.');
        }
    }
}
