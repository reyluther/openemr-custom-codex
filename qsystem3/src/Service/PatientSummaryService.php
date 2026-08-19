<?php

declare(strict_types=1);

namespace QSystem3\Service;

use DateTimeImmutable;
use QSystem3\Contracts\DatabaseAdapterInterface;

final class PatientSummaryService
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $patientPid, int $locationId): ?array
    {
        if ($patientPid < 1) {
            throw new \InvalidArgumentException('Invalid patient identifier.');
        }

        $patient = $this->database->fetchOne(
            'SELECT p.pid, p.fname, p.mname, p.lname, p.DOB AS date_of_birth, p.sex,
                    p.phone_home, p.phone_cell, p.street, p.city, p.state, p.postal_code,
                    p.providerID AS assigned_provider_id, u.fname AS provider_fname, u.lname AS provider_lname
             FROM patient_data p
             LEFT JOIN users u ON u.id = p.providerID
             WHERE p.pid = ?',
            [$patientPid]
        );
        if ($patient === null) {
            return null;
        }

        $queue = $this->database->fetchOne(
            'SELECT q.id, q.state, q.priority_class, q.senior_snapshot, q.enqueued_at,
                    q.lab_sent_at, q.lab_returned_at, q.completed_at,
                    l.display_name AS location_name, u.fname AS provider_fname, u.lname AS provider_lname
             FROM qsystem3_queue_entries q
             JOIN qsystem3_locations l ON l.id = q.location_id
             LEFT JOIN users u ON u.id = q.provider_id
             WHERE q.patient_pid = ? AND q.location_id = ?
             ORDER BY q.active DESC, q.enqueued_at DESC, q.id DESC LIMIT 1',
            [$patientPid, $locationId]
        );
        $history = $this->database->fetchAll(
            'SELECT e.from_state, e.to_state, e.event_type, e.occurred_at
             FROM qsystem3_queue_events e
             JOIN qsystem3_queue_entries q ON q.id = e.queue_entry_id
             WHERE q.patient_pid = ? AND q.location_id = ?
             ORDER BY e.occurred_at DESC, e.id DESC LIMIT 10',
            [$patientPid, $locationId]
        );

        $dob = $this->validDate((string)($patient['date_of_birth'] ?? ''));
        return [
            'identity' => [
                'pid' => (int)$patient['pid'],
                'full_name' => trim(implode(' ', array_filter([
                    (string)($patient['fname'] ?? ''),
                    (string)($patient['mname'] ?? ''),
                    (string)($patient['lname'] ?? ''),
                ], static fn(string $part): bool => $part !== ''))),
                'date_of_birth' => $dob,
                'age' => $dob === null ? null : (new DateTimeImmutable($dob))->diff(new DateTimeImmutable('today'))->y,
                'sex' => (string)($patient['sex'] ?? ''),
                'phone_home' => (string)($patient['phone_home'] ?? ''),
                'phone_cell' => (string)($patient['phone_cell'] ?? ''),
                'street' => (string)($patient['street'] ?? ''),
                'city' => (string)($patient['city'] ?? ''),
                'state' => (string)($patient['state'] ?? ''),
                'postal_code' => (string)($patient['postal_code'] ?? ''),
                'assigned_provider' => trim((string)($patient['provider_fname'] ?? '') . ' ' . (string)($patient['provider_lname'] ?? '')),
            ],
            'queue' => $queue,
            'history' => array_map(static fn(array $event): array => [
                'from_state' => $event['from_state'] ?? null,
                'to_state' => (string)($event['to_state'] ?? ''),
                'event_type' => (string)($event['event_type'] ?? ''),
                'occurred_at' => (string)($event['occurred_at'] ?? ''),
            ], $history),
            'omitted_clinical_categories' => [
                'encounters',
                'laboratory_results',
                'radiology_results',
                'medications',
                'documents',
            ],
        ];
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
