<?php

declare(strict_types=1);

namespace QSystem3\Contracts;

interface DatabaseAdapterInterface
{
    public function beginTransaction(): void;
    public function commit(): void;
    public function rollBack(): void;
    public function inTransaction(): bool;
    /** @return array<string, mixed>|null */
    public function fetchOne(string $sql, array $parameters = []): ?array;
    /** @return list<array<string, mixed>> */
    public function fetchAll(string $sql, array $parameters = []): array;
    public function execute(string $sql, array $parameters = []): int;
    public function lastInsertId(): int;
}
