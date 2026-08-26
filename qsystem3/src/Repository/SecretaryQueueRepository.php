<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use DateTimeImmutable;
use InvalidArgumentException;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\PriorityClass;
use QSystem3\Domain\QueueState;

final class SecretaryQueueRepository
{
    public const PAGE_SIZE = 50;

    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    /** @return array<string, int> */
    public function counts(int $locationId): array
    {
        $row = $this->database->fetchOne(
            "SELECT
                SUM(state = 'waiting' AND active = 1) AS waiting,
                SUM(state = 'called' AND active = 1) AS called,
                SUM(state = 'no_response' AND active = 1) AS no_response,
                SUM(state = 'awaiting_lab_xray' AND active = 1) AS awaiting_lab_xray,
                SUM(state = 'lab_xray_returned' AND active = 1) AS lab_xray_returned,
                SUM(state = 'completed' AND DATE(completed_at) = CURRENT_DATE()) AS completed_today
             FROM qsystem3_queue_entries WHERE location_id = ?",
            [$locationId]
        ) ?? [];
        $pending = $this->database->fetchOne(
            "SELECT COUNT(*) AS total FROM qsystem3_pending_patients WHERE status = 'pending' AND location_id = ?",
            [$locationId]
        );
        return [
            'waiting' => (int)($row['waiting'] ?? 0),
            'called' => (int)($row['called'] ?? 0),
            'no_response' => (int)($row['no_response'] ?? 0),
            'awaiting_lab_xray' => (int)($row['awaiting_lab_xray'] ?? 0),
            'lab_xray_returned' => (int)($row['lab_xray_returned'] ?? 0),
            'pending' => (int)($pending['total'] ?? 0),
            'completed_today' => (int)($row['completed_today'] ?? 0),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function queueRows(int $locationId, array $input): array
    {
        [$conditions, $parameters, $page] = $this->filters($input);
        array_unshift($conditions, 'q.location_id = ?');
        array_unshift($parameters, $locationId);
        $offset = ($page - 1) * self::PAGE_SIZE;
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return $this->database->fetchAll(
            'SELECT q.id, q.patient_pid, q.display_name_snapshot, q.date_of_birth_snapshot,
                    q.senior_snapshot, q.state, q.priority_class, q.enqueued_at,
                    q.lab_returned_at, q.provider_id, q.location_id, q.version,
                    l.display_name AS location_name, u.fname AS provider_fname, u.lname AS provider_lname,
                    TIMESTAMPDIFF(MINUTE, q.enqueued_at, NOW()) AS waiting_minutes
             FROM qsystem3_queue_entries q
             JOIN qsystem3_locations l ON l.id = q.location_id
             LEFT JOIN users u ON u.id = q.provider_id' . $where . '
             ORDER BY q.active DESC, q.enqueued_at, q.id
             LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset,
            $parameters
        );
    }

    /** @return list<array<string, mixed>> */
    public function pendingRows(int $locationId): array
    {
        return $this->database->fetchAll(
            "SELECT p.id, p.patient_pid, p.display_name_snapshot, p.date_of_birth,
                    p.status, p.submitted_at, p.provider_id, p.location_id,
                    l.display_name AS location_name, u.fname AS provider_fname, u.lname AS provider_lname
             FROM qsystem3_pending_patients p
             JOIN qsystem3_locations l ON l.id = p.location_id
             LEFT JOIN users u ON u.id = p.provider_id
             WHERE p.status = 'pending' AND p.location_id = ?
             ORDER BY p.submitted_at, p.id LIMIT 50",
            [$locationId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function activeLocations(): array
    {
        return $this->database->fetchAll(
            'SELECT id, display_name FROM qsystem3_locations WHERE active = 1 ORDER BY display_name, id'
        );
    }

    /** @return list<array<string, mixed>> */
    public function queueProviders(int $locationId): array
    {
        return $this->database->fetchAll(
            'SELECT DISTINCT u.id, u.fname, u.lname
             FROM qsystem3_queue_entries q JOIN users u ON u.id = q.provider_id
             WHERE q.location_id = ? ORDER BY u.lname, u.fname, u.id LIMIT 100',
            [$locationId]
        );
    }

    public function awaitingLabEntry(int $queueId,int $locationId):?array
    {
        return $this->database->fetchOne("SELECT id,version,state,location_id,provider_id FROM qsystem3_queue_entries WHERE id=? AND location_id=? AND active=1 AND state='awaiting_lab_xray' LIMIT 1",[$queueId,$locationId]);
    }

    public function revision(int$locationId):string
    {
        $queue=$this->database->fetchOne('SELECT COUNT(*) total,COALESCE(MAX(version),0) max_version,COALESCE(MAX(updated_at),\'\') changed FROM qsystem3_queue_entries WHERE location_id=?',[$locationId])??[];
        $pending=$this->database->fetchOne('SELECT COUNT(*) total,COALESCE(MAX(version),0) max_version,COALESCE(MAX(updated_at),\'\') changed FROM qsystem3_pending_patients WHERE location_id=?',[$locationId])??[];
        return hash('sha256',json_encode([$queue,$pending],JSON_THROW_ON_ERROR));
    }

    /** @return array{0: list<string>, 1: list<mixed>, 2: int} */
    private function filters(array $input): array
    {
        $conditions = [];
        $parameters = [];
        foreach (['provider' => 'q.provider_id'] as $key => $column) {
            $raw = trim((string)($input[$key] ?? ''));
            if ($raw === '') {
                continue;
            }
            $value = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false) {
                throw new InvalidArgumentException('Invalid queue filter.');
            }
            $conditions[] = $column . ' = ?';
            $parameters[] = (int)$value;
        }
        foreach (['state' => QueueState::all(), 'priority' => PriorityClass::all()] as $key => $allowed) {
            $value = trim((string)($input[$key] ?? ''));
            if ($value === '') {
                continue;
            }
            if (!in_array($value, $allowed, true)) {
                throw new InvalidArgumentException('Invalid queue filter.');
            }
            $conditions[] = $key === 'state' ? 'q.state = ?' : 'q.priority_class = ?';
            $parameters[] = $value;
        }
        $date = trim((string)($input['date'] ?? ''));
        if ($date !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Invalid queue date.');
            }
            $conditions[] = 'q.enqueued_at >= ? AND q.enqueued_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $parameters[] = $date;
            $parameters[] = $date;
        }
        $search = trim((string)($input['search'] ?? ''));
        if ($search !== '') {
            if (mb_strlen($search) > 80 || str_contains($search, '%') || str_contains($search, '_')) {
                throw new InvalidArgumentException('Invalid queue search.');
            }
            if (ctype_digit($search)) {
                $conditions[] = 'q.patient_pid = ?';
                $parameters[] = (int)$search;
            } elseif (mb_strlen($search) >= 2) {
                $conditions[] = 'q.display_name_snapshot LIKE ?';
                $parameters[] = $search . '%';
            } else {
                throw new InvalidArgumentException('Queue name search requires at least two characters.');
            }
        }
        $page = filter_var($input['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        return [$conditions, $parameters, $page === false ? 1 : (int)$page];
    }
}
