<?php

declare(strict_types=1);

/**
 * qsystem3 runtime bootstrap.
 *
 * OpenEMR owns authentication, sessions, site selection, and the database
 * connection. qsystem3 never stores database credentials.
 */
$ignoreAuth = false;
$sessionAllowWrite = true;
// Phase 1 is intentionally bound to the approved active site.
$_GET['site'] = 'default';

require_once dirname(__DIR__) . '/interface/globals.php';

require_once __DIR__ . '/src/Support/Autoloader.php';
\QSystem3\Support\Autoloader::register(__DIR__ . '/src');
