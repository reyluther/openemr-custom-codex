<?php

declare(strict_types=1);

namespace QSystem3\Contracts;

interface DatabaseConnectionInterface
{
    /**
     * Return OpenEMR's configured database connection. Implementations must not
     * contain credentials or create a second connection configuration.
     */
    public function connection(): DatabaseAdapterInterface;
}
