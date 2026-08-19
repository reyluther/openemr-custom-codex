<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use QSystem3\Authorization\OpenEmrAclAuthorization;
use QSystem3\Controller\SecretaryController;
use QSystem3\Controller\StaffHomeController;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Http\Router;
use QSystem3\Infrastructure\AdodbDatabaseAdapter;
use QSystem3\Repository\PatientAccessAuditRepository;
use QSystem3\Repository\SecretaryQueueRepository;
use QSystem3\Service\PatientSearchService;
use QSystem3\Service\PatientSummaryService;
use QSystem3\View\SecretaryView;

$request = Request::fromGlobals();
$authorization = new OpenEmrAclAuthorization();
$database = new AdodbDatabaseAdapter($GLOBALS['adodb']['db']);
$queues = new SecretaryQueueRepository($database);
$view = new SecretaryView();
$secretary = new SecretaryController(
    $authorization,
    $queues,
    new PatientSearchService($database),
    new PatientSummaryService($database),
    new PatientAccessAuditRepository($database),
    $view,
);
$staffHome = new StaffHomeController(
    $authorization,
    static fn(): int => count($queues->activeLocations()),
);
$router = new Router($authorization, $secretary, $staffHome);

try {
    $response = $router->dispatch($request);
    $response->send();
} catch (Throwable $exception) {
    error_log('qsystem3 request failed: ' . $exception->getMessage());
    Response::text('The qsystem3 request could not be completed.', 500)->send();
}
