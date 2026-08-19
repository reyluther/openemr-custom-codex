<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use QSystem3\Authorization\OpenEmrAclAuthorization;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Http\Router;

$request = Request::fromGlobals();
$authorization = new OpenEmrAclAuthorization();
$router = new Router($authorization);

try {
    $response = $router->dispatch($request);
    $response->send();
} catch (Throwable $exception) {
    error_log('qsystem3 request failed: ' . $exception->getMessage());
    Response::text('The qsystem3 request could not be completed.', 500)->send();
}
