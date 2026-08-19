<?php

declare(strict_types=1);

namespace QSystem3\Service;

use DateTimeImmutable;
use InvalidArgumentException;
use QSystem3\Contracts\DatabaseAdapterInterface;

final class PatientSearchService
{
    public const RESULT_LIMIT = 25;

    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    /** @return list<array<string, mixed>> */
    public function search(array $input): array
    {
        [$conditions, $parameters] = $this->criteria($input);
        $page = $this->page($input);
        $offset = ($page - 1) * self::RESULT_LIMIT;

        $rows = $this->database->fetchAll(
            'SELECT p.pid, p.fname, p.mname, p.lname, p.DOB AS date_of_birth,
                    p.sex, p.city, p.state, p.phone_home, p.phone_cell
             FROM patient_data p
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY p.lname, p.fname, p.mname, p.pid
             LIMIT ' . self::RESULT_LIMIT . ' OFFSET ' . $offset,
            $parameters
        );

        return array_map(fn(array $row): array => $this->publicResult($row), $rows);
    }

    public function filterCount(array $input): int
    {
        [$conditions] = $this->criteria($input);
        return count($conditions);
    }

    /** @return array{0: list<string>, 1: list<mixed>} */
    private function criteria(array $input): array
    {
        $conditions = [];
        $parameters = [];
        $pidText = trim((string)($input['pid'] ?? ''));
        if ($pidText !== '') {
            $pid = filter_var($pidText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($pid === false) {
                throw new InvalidArgumentException('PID must be a positive number.');
            }
            $conditions[] = 'p.pid = ?';
            $parameters[] = (int)$pid;
        }

        foreach (['first_name' => 'fname', 'middle_name' => 'mname', 'last_name' => 'lname'] as $key => $column) {
            $value = trim((string)($input[$key] ?? ''));
            if ($value === '') {
                continue;
            }
            if (str_contains($value, '%') || str_contains($value, '_') || mb_strlen($value) < 2 || mb_strlen($value) > 80) {
                throw new InvalidArgumentException('Names require 2–80 characters and cannot contain wildcards.');
            }
            $conditions[] = "p.{$column} LIKE ?";
            $parameters[] = $value . '%';
        }

        $dob = trim((string)($input['dob'] ?? ''));
        if ($dob !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $dob);
            if ($parsed === false || $parsed->format('Y-m-d') !== $dob) {
                throw new InvalidArgumentException('Date of birth must use YYYY-MM-DD.');
            }
            $conditions[] = 'p.DOB = ?';
            $parameters[] = $dob;
        }

        if ($conditions === []) {
            throw new InvalidArgumentException('Enter a PID, date of birth, or at least two name characters.');
        }
        return [$conditions, $parameters];
    }

    private function page(array $input): int
    {
        $value = filter_var($input['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        return $value === false ? 1 : (int)$value;
    }

    /** @return array<string, mixed> */
    private function publicResult(array $row): array
    {
        $dob = $this->validDate((string)($row['date_of_birth'] ?? ''));
        return [
            'pid' => (int)$row['pid'],
            'full_name' => trim(implode(' ', array_filter([
                (string)($row['fname'] ?? ''),
                (string)($row['mname'] ?? ''),
                (string)($row['lname'] ?? ''),
            ], static fn(string $part): bool => $part !== ''))),
            'date_of_birth' => $dob,
            'age' => $dob === null ? null : (new DateTimeImmutable($dob))->diff(new DateTimeImmutable('today'))->y,
            'sex' => (string)($row['sex'] ?? ''),
            'city' => (string)($row['city'] ?? ''),
            'state' => (string)($row['state'] ?? ''),
            'phone' => $this->maskedPhone((string)($row['phone_cell'] ?: $row['phone_home'] ?? '')),
        ];
    }

    private function validDate(string $value): ?string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function maskedPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        return strlen($digits) >= 4 ? '•••-•••-' . substr($digits, -4) : '';
    }
}
