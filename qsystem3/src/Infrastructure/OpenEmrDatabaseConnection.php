<?php

declare(strict_types=1);

namespace QSystem3\Infrastructure;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Contracts\DatabaseConnectionInterface;
use RuntimeException;

final class OpenEmrDatabaseConnection implements DatabaseConnectionInterface
{
    public function connection(): DatabaseAdapterInterface
    {
        $connection = $GLOBALS['adodb']['db'] ?? null;
        if (!is_object($connection)) {
            throw new RuntimeException('OpenEMR database connection is unavailable.');
        }

        return new AdodbDatabaseAdapter($connection);
    }
}
