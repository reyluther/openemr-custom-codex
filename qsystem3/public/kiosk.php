<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_name('QSystem3Kiosk');
    session_start(['cookie_path' => '/qsystem3', 'cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true, 'use_cookies' => true, 'use_only_cookies' => true]);
}
$ignoreAuth = true;
$sessionAllowWrite = false;
$_GET['site'] = 'default';
require dirname(__DIR__, 2) . '/interface/globals.php';
require dirname(__DIR__) . '/src/Support/Autoloader.php';
\QSystem3\Support\Autoloader::register(dirname(__DIR__) . '/src');

use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Infrastructure\AdodbDatabaseAdapter;
use QSystem3\Repository\KioskRepository;
use QSystem3\Service\KioskService;
use QSystem3\View\KioskView;

try {
    $request = Request::fromGlobals();
    if ($request->method !== 'GET' || !preg_match('#^/qsystem3/([a-z0-9-]+)/kiosk(?:/(data))?/?$#', $request->path, $match)) {
        Response::text('Kiosk route not found.', 404)->send();
        return;
    }
    $service = new KioskService(new KioskRepository(new AdodbDatabaseAdapter($GLOBALS['adodb']['db'])));
    $location = $service->location($match[1]);
    if ($location === null) {
        Response::text('Kiosk location not found.', 404)->send();
        return;
    }
    if (($match[2] ?? '') === 'data') {
        Response::json($service->snapshot((int)$location['id']))->send();
        return;
    }
    Response::html((new KioskView())->page($location))->send();
} catch (Throwable $exception) {
    error_log('qsystem3 kiosk request failed safely: ' . get_class($exception) . ': ' . $exception->getMessage());
    Response::text('The kiosk could not be loaded.', 500)->send();
}
