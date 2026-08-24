<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\ConflictException;
use QSystem3\Domain\InvalidQueueTransitionException;
use QSystem3\Domain\QueueState;
use QSystem3\Domain\StaleVersionException;
use QSystem3\Domain\StateTransition;
use QSystem3\Domain\StorageException;
use QSystem3\Infrastructure\Transaction;

final class QueueEntryRepository
{
    public function __construct(
        private readonly DatabaseAdapterInterface $database,
        private readonly QueueEventRepository $events,
    ) {
    }

    public function createActiveEntry(array $entry): int
    {
        return Transaction::run($this->database, function () use ($entry): int {
            return $this->createActiveEntryLocked($entry);
        });
    }

    /** Call only while the caller owns the surrounding database transaction. */
    public function createActiveEntryLocked(array $entry): int
    {
            $identity = [$entry['patient_pid'], $entry['provider_id'], $entry['location_id']];
            $existing = $this->database->fetchOne(
                'SELECT id FROM qsystem3_queue_entries
                 WHERE active = 1 AND patient_pid = ? AND provider_id = ? AND location_id = ? FOR UPDATE',
                $identity
            );
            if ($existing !== null) {
                throw new ConflictException('An active queue entry already exists for this patient, provider, and location.');
            }

            try {
                $this->database->execute(
                    'INSERT INTO qsystem3_queue_entries
                     (patient_pid, provider_id, location_id, state, active, callable, priority_class, priority_weight,
                      senior_snapshot, language_code, display_name_snapshot, date_of_birth_snapshot, queue_specific_data,
                      enqueued_at, created_at, updated_at)
                     VALUES (?, ?, ?, ?, 1, 1, ?, ?, ?, ?, ?, ?, ?, NOW(6), NOW(6), NOW(6))',
                    [
                        $entry['patient_pid'],
                        $entry['provider_id'],
                        $entry['location_id'],
                        $entry['state'] ?? QueueState::WAITING,
                        $entry['priority_class'],
                        $entry['priority_weight'],
                        $entry['senior_snapshot'] ?? 0,
                        $entry['language_code'],
                        $entry['display_name_snapshot'],
                        $entry['date_of_birth_snapshot'] ?? null,
                        isset($entry['queue_specific_data']) ? json_encode($entry['queue_specific_data'], JSON_THROW_ON_ERROR) : null,
                    ]
                );
            } catch (StorageException $exception) {
                throw new ConflictException('The active queue entry could not be created.', 0, $exception);
            }

            $created = $this->database->fetchOne(
                'SELECT id FROM qsystem3_queue_entries
                 WHERE active = 1 AND patient_pid = ? AND provider_id = ? AND location_id = ? FOR UPDATE',
                $identity
            );
            if ($created === null || (int)$created['id'] < 1) {
                throw new StorageException('The inserted queue entry could not be resolved.');
            }
            $id = (int)$created['id'];
            $this->events->append(
                $id,
                null,
                $entry['state'] ?? QueueState::WAITING,
                'check_in',
                $entry['actor_type'] ?? 'system',
                $entry['actor_user_id'] ?? null,
                $entry['reason'] ?? null
            );
            return $id;
    }

    public function transition(int $queueId, string $fromState, string $toState, int $expectedVersion, int $actorUserId, string $actorType, ?string $reason = null, ?array $metadata = null): void
    {
        Transaction::run($this->database, function () use ($queueId, $fromState, $toState, $expectedVersion, $actorUserId, $actorType, $reason, $metadata): void {
            $this->transitionLocked($queueId, $fromState, $toState, $expectedVersion, $actorUserId, $actorType, $reason, $metadata);
        });
    }

    public function lockAndValidate(int $queueId, string $expectedState, int $expectedVersion): array
    {
        $row = $this->getForUpdate($queueId);
        if ($row === null) {
            throw new ConflictException('The queue entry no longer exists.');
        }
        if ((int)$row['version'] !== $expectedVersion) {
            throw new StaleVersionException();
        }
        if ((string)$row['state'] !== $expectedState) {
            throw new InvalidQueueTransitionException((string)$row['state'], $expectedState);
        }
        return $row;
    }

    /** @return array<string, mixed> */
    public function transitionLocked(int $queueId, string $fromState, string $toState, int $expectedVersion, int $actorUserId, string $actorType, ?string $reason = null, ?array $metadata = null): array
    {
        $this->lockAndValidate($queueId, $fromState, $expectedVersion);
        try {
            StateTransition::assertAllowed($fromState, $toState);
        } catch (\InvalidArgumentException) {
            throw new InvalidQueueTransitionException($fromState, $toState);
        }

        $set = ['state = ?', 'version = version + 1', 'updated_at = NOW(6)'];
        $parameters = [$toState];
        switch ($toState) {
            case QueueState::CALLED:
                $set[] = 'callable = 1';
                $set[] = 'called_at = COALESCE(called_at, NOW(6))';
                $set[] = 'last_called_at = NOW(6)';
                break;
            case QueueState::NO_RESPONSE:
                $set[] = 'callable = 0';
                $set[] = 'call_attempt_count = call_attempt_count + 1';
                break;
            case QueueState::WAITING:
                $set[] = 'callable = 1';
                if ($fromState === QueueState::NO_RESPONSE) {
                    $set[] = 'requeued_at = NOW(6)';
                }
                break;
            case QueueState::AWAITING_LAB_XRAY:
                $set[] = 'callable = 0';
                $set[] = 'lab_sent_at = NOW(6)';
                break;
            case QueueState::LAB_XRAY_RETURNED:
                $set[] = 'callable = 1';
                $set[] = 'lab_returned_at = NOW(6)';
                $set[] = "priority_class = 'lab_xray_returned'";
                $set[] = 'priority_weight = 3';
                break;
            case QueueState::SENT_TO_ASC:
                $set[] = 'callable = 0';
                break;
            case QueueState::COMPLETED:
                $set[] = 'active = 0';
                $set[] = 'callable = 0';
                $set[] = 'completed_at = NOW(6)';
                break;
            case QueueState::CANCELLED:
                $set[] = 'active = 0';
                $set[] = 'callable = 0';
                $set[] = 'cancelled_at = NOW(6)';
                break;
        }

        $parameters[] = $queueId;
        $parameters[] = $fromState;
        $parameters[] = $expectedVersion;
        $affected = $this->database->execute(
            'UPDATE qsystem3_queue_entries SET ' . implode(', ', $set) . ' WHERE id = ? AND state = ? AND version = ?',
            $parameters
        );
        if ($affected !== 1) {
            throw new StaleVersionException();
        }

        $this->events->append($queueId, $fromState, $toState, 'state_transition', $actorType, $actorUserId, $reason, $metadata);
        return $this->find($queueId) ?? throw new ConflictException('The queue entry could not be reloaded.');
    }

    /** @return array<string, mixed>|null */
    public function find(int $queueId): ?array
    {
        return $this->database->fetchOne('SELECT * FROM qsystem3_queue_entries WHERE id = ?', [$queueId]);
    }

    /** @return array<string, mixed>|null */
    private function getForUpdate(int $queueId): ?array
    {
        return $this->database->fetchOne('SELECT * FROM qsystem3_queue_entries WHERE id = ? FOR UPDATE', [$queueId]);
    }

    /** @return list<array<string, mixed>> */
    public function findOtherActiveEntries(int $patientPid, ?int $excludeQueueId = null): array
    {
        $sql = 'SELECT id, patient_pid, provider_id, location_id, state, callable, enqueued_at
                FROM qsystem3_queue_entries WHERE patient_pid = ? AND active = 1';
        $parameters = [$patientPid];
        if ($excludeQueueId !== null) {
            $sql .= ' AND id <> ?';
            $parameters[] = $excludeQueueId;
        }
        return $this->database->fetchAll($sql . ' ORDER BY enqueued_at, id', $parameters);
    }

    /** @return list<array<string, mixed>> */
    public function callableCandidatesForUpdate(int $providerId, int $locationId): array
    {
        return $this->database->fetchAll(
            "SELECT id AS queue_id, state, version, priority_class, enqueued_at, manual_position
             FROM qsystem3_queue_entries
             WHERE provider_id = ? AND location_id = ? AND active = 1 AND callable = 1
               AND state IN ('waiting', 'lab_xray_returned')
             ORDER BY CASE WHEN manual_position IS NULL THEN 1 ELSE 0 END, manual_position, enqueued_at, id
             FOR UPDATE",
            [$providerId, $locationId]
        );
    }

    public function currentCalledForUpdate(int $providerId, int $locationId): ?array
    {
        return $this->database->fetchOne(
            "SELECT * FROM qsystem3_queue_entries WHERE provider_id = ? AND location_id = ?
             AND active = 1 AND state = 'called' LIMIT 1 FOR UPDATE", [$providerId, $locationId]
        );
    }

    public function reorder(int $queueId, int $expectedVersion, int $providerId, int $locationId, string $direction, int $actorUserId): void
    {
        if (!in_array($direction, ['up', 'down'], true)) {
            throw new \InvalidArgumentException('Invalid queue direction.');
        }
        Transaction::run($this->database, function () use ($queueId, $expectedVersion, $providerId, $locationId, $direction, $actorUserId): void {
            $rows=$this->database->fetchAll(
                "SELECT id,state,version,manual_position FROM qsystem3_queue_entries
                 WHERE provider_id=? AND location_id=? AND active=1 AND callable=1
                   AND state IN ('waiting','lab_xray_returned')
                 ORDER BY CASE WHEN manual_position IS NULL THEN 1 ELSE 0 END,manual_position,enqueued_at,id FOR UPDATE",
                [$providerId,$locationId]
            );
            $index=null;
            foreach($rows as$i=>$row)if((int)$row['id']===$queueId){$index=$i;break;}
            if($index===null)throw new ConflictException('The patient is no longer reorderable.');
            if((int)$rows[$index]['version']!==$expectedVersion)throw new StaleVersionException();
            $other=$direction==='up'?$index-1:$index+1;
            if(!isset($rows[$other]))throw new ConflictException('The patient is already at the end of the queue.');
            [$rows[$index],$rows[$other]]=[$rows[$other],$rows[$index]];
            foreach($rows as$position=>$row){
                $affected=$this->database->execute('UPDATE qsystem3_queue_entries SET manual_position=?,version=version+1,updated_at=NOW(6) WHERE id=? AND version=?',[$position+1,(int)$row['id'],(int)$row['version']]);
                if($affected!==1)throw new StaleVersionException();
            }
            $moved=$rows[$other];
            $this->events->append($queueId,(string)$moved['state'],(string)$moved['state'],'queue_reorder','provider',$actorUserId,'manual_reorder_'.$direction,['direction'=>$direction,'position'=>$other+1]);
        });
    }
}
