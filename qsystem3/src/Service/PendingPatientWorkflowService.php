<?php

declare(strict_types=1);

namespace QSystem3\Service;

use DateTimeImmutable;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Contracts\PatientCreatorInterface;
use QSystem3\Domain\PriorityClass;
use QSystem3\Domain\StaleVersionException;
use QSystem3\Infrastructure\Transaction;
use QSystem3\Repository\PublicIntakeRepository;
use QSystem3\Repository\QueueEntryRepository;

final class PendingPatientWorkflowService
{
    public function __construct(private readonly DatabaseAdapterInterface $db, private readonly PublicIntakeRepository $intake, private readonly QueueEntryRepository $queues, private readonly PatientCreatorInterface $creator) {}

    public function resolve(int $id, int $version, string $decision, ?int $existingPid, int $actorId, string $username): void
    {
        if (in_array($decision, ['rejected', 'cancelled', 'needs_correction'], true)) {
            Transaction::run($this->db, function () use ($id, $version, $decision, $actorId, $username): void {
                $pending = $this->lockPending($id, $version);
                $this->update($id, (int)$pending['version'], $decision, null, $decision, $actorId, $username, null);
            });
            return;
        }
        if ($decision === 'associated_existing') {
            Transaction::run($this->db, function () use ($id, $version, $existingPid, $actorId, $username): void {
                $pending = $this->lockPending($id, $version);
                $this->assertChoice($pending);
                $patient = $this->db->fetchOne('SELECT pid, DOB, fname, lname FROM patient_data WHERE pid = ?', [$existingPid]);
                if ($patient === null) throw new \InvalidArgumentException('Selected patient does not exist.');
                $this->queueAndResolveLocked($pending, $patient, 'associated_existing', $actorId, $username);
            });
            return;
        }
        if ($decision !== 'approved_new') throw new \InvalidArgumentException('Invalid pending decision.');

        $pending = Transaction::run($this->db, function () use ($id, $version, $username): array {
            $pending = $this->lockPending($id, $version);
            $this->assertChoice($pending);
            if ((int)($pending['resolved_patient_pid'] ?? 0) > 0) return $pending;
            $data = json_decode((string)$pending['registration_payload'], true, 32, JSON_THROW_ON_ERROR);
            $possibleDuplicate = $this->intake->duplicateLikely($data) ? 1 : (int)$pending['possible_duplicate'];
            $changed = $this->db->execute(
                "UPDATE qsystem3_pending_patients SET status='recovery_required', resolution_decision='approved_new',
                 resolution_actor_username=?, possible_duplicate=?, recovery_message='Patient creation or queue completion requires recovery',
                 version=version+1, updated_at=NOW(6) WHERE id=? AND version=?",
                [$username, $possibleDuplicate, $id, $version]
            );
            if ($changed !== 1) throw new StaleVersionException();
            $this->intake->history($id, (string)$pending['status'], 'recovery_required', 'secretary', $username, ['decision' => 'approved_new']);
            return $this->db->fetchOne('SELECT * FROM qsystem3_pending_patients WHERE id = ?', [$id]) ?? throw new StaleVersionException();
        });

        $data = json_decode((string)$pending['registration_payload'], true, 32, JSON_THROW_ON_ERROR);
        $data['provider_id'] = (int)$pending['provider_id'];
        $pid = (int)($pending['resolved_patient_pid'] ?? 0);
        if ($pid < 1) {
            $pid = $this->creator->create($data);
            $changed = $this->db->execute(
                'UPDATE qsystem3_pending_patients SET resolved_patient_pid=?, version=version+1, updated_at=NOW(6)
                 WHERE id=? AND version=? AND resolved_patient_pid IS NULL',
                [$pid, $id, (int)$pending['version']]
            );
            if ($changed !== 1) throw new StaleVersionException();
            $pending = $this->db->fetchOne('SELECT * FROM qsystem3_pending_patients WHERE id = ?', [$id]) ?? throw new StaleVersionException();
        }

        Transaction::run($this->db, function () use ($pending, $pid, $actorId, $username): void {
            $locked = $this->lockPending((int)$pending['id'], (int)$pending['version']);
            $patient = $this->db->fetchOne('SELECT pid, DOB, fname, lname FROM patient_data WHERE pid = ?', [$pid]);
            if ($patient === null) throw new \RuntimeException('The created patient record could not be found.');
            $this->queueAndResolveLocked($locked, $patient, 'approved_new', $actorId, $username);
        });
    }

    private function lockPending(int $id, int $version): array
    {
        $pending = $this->db->fetchOne('SELECT * FROM qsystem3_pending_patients WHERE id = ? FOR UPDATE', [$id]);
        if ($pending === null || (int)$pending['version'] !== $version || !in_array((string)$pending['status'], ['pending_review', 'needs_correction', 'recovery_required'], true)) throw new StaleVersionException();
        return $pending;
    }

    private function assertChoice(array $pending): void
    {
        if (!$this->intake->validChoice((int)$pending['location_id'], (int)$pending['provider_id'])) throw new \RuntimeException('Provider or clinic is no longer active.');
    }

    private function queueAndResolveLocked(array $pending, array $patient, string $decision, int $actorId, string $username): void
    {
        $priority = PriorityClass::fromPatient((string)$patient['DOB'], false, new DateTimeImmutable('today'));
        $this->queues->createActiveEntryLocked([
            'patient_pid'=>(int)$patient['pid'], 'provider_id'=>(int)$pending['provider_id'], 'location_id'=>(int)$pending['location_id'],
            'priority_class'=>$priority, 'priority_weight'=>PriorityClass::DEFAULT_WEIGHTS[$priority],
            'senior_snapshot'=>$priority===PriorityClass::SENIOR?1:0, 'language_code'=>$pending['language_code'],
            'display_name_snapshot'=>trim($patient['fname'].' '.$patient['lname']), 'date_of_birth_snapshot'=>$patient['DOB'],
            'actor_type'=>'secretary', 'actor_user_id'=>$actorId,
        ]);
        $this->update((int)$pending['id'], (int)$pending['version'], $decision, (int)$patient['pid'], $decision, $actorId, $username, null);
    }

    private function update(int $id, int $version, string $status, ?int $pid, string $decision, int $actorId, string $username, ?string $recovery): void
    {
        $changed = $this->db->execute(
            'UPDATE qsystem3_pending_patients SET status=?, resolved_patient_pid=?, resolution_decision=?, resolution_actor_username=?, recovery_message=?, reviewed_at=NOW(6), reviewed_by_user_id=?, version=version+1, updated_at=NOW(6) WHERE id=? AND version=?',
            [$status, $pid, $decision, $username, $recovery, $actorId, $id, $version]
        );
        if ($changed !== 1) throw new StaleVersionException();
        $this->intake->history($id, null, $status, 'secretary', $username, ['decision'=>$decision]);
    }
}
