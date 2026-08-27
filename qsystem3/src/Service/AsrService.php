<?php

declare(strict_types=1);

namespace QSystem3\Service;

use DateTimeImmutable;
use QSystem3\Repository\AsrRepository;

final class AsrService
{
    public function __construct(private readonly AsrRepository $repository)
    {
    }

    public function load(int $queueId, int $locationId): ?array
    {
        $row = $this->repository->forQueueEntry($queueId, $locationId);
        if ($row === null) return null;
        $dob = (string)($row['date_of_birth'] ?? '');
        $age = '';
        try {
            if ($dob !== '') $age = (string)(new DateTimeImmutable($dob))->diff(new DateTimeImmutable('today'))->y;
        } catch (\Throwable) {
            $dob = '';
        }
        $address = implode(', ', array_filter(array_map('trim', [
            (string)($row['street'] ?? ''), (string)($row['city'] ?? ''),
            (string)($row['address_state'] ?? ''), (string)($row['postal_code'] ?? ''),
            (string)($row['country_code'] ?? ''),
        ]), static fn(string $part): bool => $part !== ''));
        return array_merge($row, [
            'age' => $age,
            'date_of_birth' => $dob,
            'address' => $address,
            'contact_number' => trim((string)($row['phone_cell'] ?? '')) ?: trim((string)($row['phone_home'] ?? '')),
            'provider_name' => trim(implode(' ', array_filter([(string)($row['provider_fname'] ?? ''), (string)($row['provider_mname'] ?? ''), (string)($row['provider_lname'] ?? '')]))),
            'patient_type' => (int)($row['previous_visit_count'] ?? 0) > 0 ? 'Previous' : 'New',
        ]);
    }
}
