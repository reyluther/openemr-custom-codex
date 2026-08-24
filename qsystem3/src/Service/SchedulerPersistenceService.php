<?php

declare(strict_types=1);

namespace QSystem3\Service;

use DateTimeImmutable;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Infrastructure\Transaction;
use QSystem3\Repository\QueueEntryRepository;
use QSystem3\Repository\SchedulerStateRepository;
use QSystem3\Scheduling\FairScheduler;
use QSystem3\Domain\ConflictException;

final class SchedulerPersistenceService
{
    public function __construct(
        private readonly DatabaseAdapterInterface $database,
        private readonly QueueEntryRepository $queues,
        private readonly SchedulerStateRepository $states,
        private readonly FairScheduler $scheduler = new FairScheduler(),
    ) {
    }

    /** @return array<string, mixed>|null */
    public function callNext(int $providerId, int $locationId, int $actorId, DateTimeImmutable $now, array $weights, int $maximumWaitSeconds, int $agingStepSeconds = 900): ?array
    {
        return Transaction::run($this->database, function () use ($providerId, $locationId, $actorId, $now, $weights, $maximumWaitSeconds, $agingStepSeconds): ?array {
            $state = $this->states->getForUpdate($providerId, $locationId);
            if ($this->queues->currentCalledForUpdate($providerId, $locationId) !== null) {
                throw new ConflictException('Complete or release the current called patient before calling another.');
            }
            $candidates = $this->queues->callableCandidatesForUpdate($providerId, $locationId);
            foreach($candidates as$candidate)if(($candidate['manual_position']??null)!==null){
                return $this->queues->transitionLocked((int)$candidate['queue_id'],(string)$candidate['state'],'called',(int)$candidate['version'],$actorId,'provider','manual_order_call');
            }
            $selection = $this->scheduler->selectNext($candidates, $state, $now, $weights, $maximumWaitSeconds, $agingStepSeconds);
            $this->states->save($providerId, $locationId, $selection['state']);
            if ($selection['patient'] === null) {
                return null;
            }

            return $this->queues->transitionLocked(
                $selection['patient']->queueId,
                (string)$selection['patient']->currentState,
                'called',
                (int)$selection['patient']->version,
                $actorId,
                'provider',
                'scheduler_call'
            );
        });
    }
}
