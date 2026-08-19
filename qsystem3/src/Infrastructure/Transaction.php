<?php

declare(strict_types=1);

namespace QSystem3\Infrastructure;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class Transaction
{
    public static function run(DatabaseAdapterInterface $database, callable $operation): mixed
    {
        $database->beginTransaction();
        try {
            $result = $operation();
            $database->commit();
            return $result;
        } catch (\Throwable $exception) {
            $database->rollBack();
            throw $exception;
        }
    }
}
