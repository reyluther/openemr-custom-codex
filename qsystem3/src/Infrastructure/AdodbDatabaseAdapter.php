<?php

declare(strict_types=1);

namespace QSystem3\Infrastructure;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\StorageException;

final class AdodbDatabaseAdapter implements DatabaseAdapterInterface
{
    public function __construct(private readonly object $connection)
    {
    }

    public function beginTransaction(): void
    {
        $this->connection->StartTrans();
    }

    public function commit(): void
    {
        $this->connection->CompleteTrans();
    }

    public function rollBack(): void
    {
        $this->connection->FailTrans();
        $this->connection->CompleteTrans();
    }

    public function inTransaction(): bool
    {
        return method_exists($this->connection, 'HasTrans') && $this->connection->HasTrans();
    }

    public function fetchOne(string $sql, array $parameters = []): ?array
    {
        try {
            $row = $this->connection->GetRow($sql, $parameters);
            return is_array($row) && $row !== [] ? $row : null;
        } catch (\Throwable $exception) {
            throw StorageException::from($exception);
        }
    }

    public function fetchAll(string $sql, array $parameters = []): array
    {
        try {
            $rows = $this->connection->GetArray($sql, $parameters);
            return is_array($rows) ? $rows : [];
        } catch (\Throwable $exception) {
            throw StorageException::from($exception);
        }
    }

    public function execute(string $sql, array $parameters = []): int
    {
        try {
            $result = $this->connection->Execute($sql, $parameters);
            if ($result === false) {
                $detail = trim((string)($GLOBALS['last_mysql_error'] ?? ''));
                if ($detail === '' && method_exists($this->connection, 'ErrorMsg')) {
                    $detail = trim((string)$this->connection->ErrorMsg());
                }
                throw new \RuntimeException('Database statement failed' . ($detail === '' ? '.' : ': ' . $detail));
            }
            return (int)$this->connection->Affected_Rows();
        } catch (\Throwable $exception) {
            throw StorageException::from($exception);
        }
    }

    public function lastInsertId(): int
    {
        return (int)$this->connection->Insert_ID();
    }
}
