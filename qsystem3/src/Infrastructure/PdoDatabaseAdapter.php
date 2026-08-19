<?php

declare(strict_types=1);

namespace QSystem3\Infrastructure;

use PDO;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\StorageException;

final class PdoDatabaseAdapter implements DatabaseAdapterInterface
{
    public function __construct(private readonly PDO $pdo)
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    public function beginTransaction(): void { $this->pdo->beginTransaction(); }
    public function commit(): void { $this->pdo->commit(); }
    public function rollBack(): void { if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); } }
    public function inTransaction(): bool { return $this->pdo->inTransaction(); }

    public function fetchOne(string $sql, array $parameters = []): ?array
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($parameters);
            $row = $statement->fetch();
            return $row === false ? null : $row;
        } catch (\Throwable $exception) {
            throw StorageException::from($exception);
        }
    }

    public function fetchAll(string $sql, array $parameters = []): array
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($parameters);
            return $statement->fetchAll();
        } catch (\Throwable $exception) {
            throw StorageException::from($exception);
        }
    }

    public function execute(string $sql, array $parameters = []): int
    {
        try {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($parameters);
            return $statement->rowCount();
        } catch (\Throwable $exception) {
            throw StorageException::from($exception);
        }
    }

    public function lastInsertId(): int
    {
        return (int)$this->pdo->lastInsertId();
    }
}
