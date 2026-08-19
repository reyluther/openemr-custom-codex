<?php

declare(strict_types=1);

namespace QSystem3\Tests\Support;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class FakeDatabaseAdapter implements DatabaseAdapterInterface
{
    /** @var list<array{sql: string, parameters: array}> */
    public array $queries = [];
    /** @var list<array<string, mixed>|null> */
    public array $oneResults = [];
    /** @var list<list<array<string, mixed>>> */
    public array $allResults = [];
    public bool $failExecute = false;
    public int $insertId = 1;

    public function beginTransaction(): void {}
    public function commit(): void {}
    public function rollBack(): void {}
    public function inTransaction(): bool { return false; }

    public function fetchOne(string $sql, array $parameters = []): ?array
    {
        $this->queries[] = ['sql' => $sql, 'parameters' => $parameters];
        return array_shift($this->oneResults);
    }

    public function fetchAll(string $sql, array $parameters = []): array
    {
        $this->queries[] = ['sql' => $sql, 'parameters' => $parameters];
        return array_shift($this->allResults) ?? [];
    }

    public function execute(string $sql, array $parameters = []): int
    {
        $this->queries[] = ['sql' => $sql, 'parameters' => $parameters];
        if ($this->failExecute) {
            throw new \RuntimeException('simulated audit failure');
        }
        return 1;
    }

    public function lastInsertId(): int { return $this->insertId; }
}
