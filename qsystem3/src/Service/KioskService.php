<?php

declare(strict_types=1);

namespace QSystem3\Service;

use QSystem3\Repository\KioskRepository;

final class KioskService
{
    private const LABELS = [
        'waiting' => 'Waiting',
        'called' => 'Now Calling',
        'no_response' => 'No Response',
        'awaiting_lab_xray' => 'At Lab/X-ray',
        'lab_xray_returned' => 'Returned from Lab/X-ray',
    ];

    public function __construct(private readonly KioskRepository $repository)
    {
    }

    public function location(string $code): ?array
    {
        return $this->repository->activeLocation($code);
    }

    /** @return array{revision:string,patients:list<array{pid:int,initials:string,status:string,called:bool,call_token:?string}>} */
    public function snapshot(int $locationId): array
    {
        $patients = [];
        $revisionParts = [];
        foreach ($this->repository->activePatients($locationId) as $row) {
            $state = (string)$row['state'];
            if (!isset(self::LABELS[$state])) {
                continue;
            }
            $called = $state === 'called';
            $callToken = $called ? hash('sha256', implode('|', [
                (string)$row['id'],
                (string)$row['version'],
                (string)($row['last_called_at'] ?? ''),
            ])) : null;
            $patients[] = [
                'pid' => (int)$row['patient_pid'],
                'initials' => self::initials((string)$row['display_name_snapshot']),
                'status' => self::LABELS[$state],
                'called' => $called,
                'call_token' => $callToken,
            ];
            $revisionParts[] = implode(':', [(string)$row['id'], (string)$row['version'], $state]);
        }
        return ['revision' => hash('sha256', implode('|', $revisionParts)), 'patients' => $patients];
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = [];
        foreach ($parts as $part) {
            $letter = function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
            $initials[] = (function_exists('mb_strtoupper') ? mb_strtoupper($letter, 'UTF-8') : strtoupper($letter)) . '.';
        }
        return $initials === [] ? '—' : implode(' ', $initials);
    }
}
