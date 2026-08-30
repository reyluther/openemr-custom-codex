<?php

declare(strict_types=1);

// This entry point deliberately allows an unauthenticated request so an ASC
// nurse can start at the dashboard URL. OpenEMR still performs all login and
// session handling; this file never receives or verifies a password.
$ignoreAuth = true;
$sessionAllowWrite = true;
$_GET['site'] = 'default';
require_once dirname(__DIR__, 2) . '/interface/globals.php';

$dashboard = '/qsystem3/dvmc/asc';

if (!empty($_SESSION['authUser']) && !empty($_SESSION['authUserID'])) {
    require __DIR__ . '/index.php';
    exit;
}

$_SESSION['qsystem3_login_return'] = $dashboard;
header('Location: ' . $GLOBALS['webroot'] . '/interface/login/login.php?site=default&qsystem3_return=dvmc-asc', true, 302);
exit;
