<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$mode = $argv[1] ?? '';
if (!in_array($mode, ['--dry-run', '--apply'], true) || count($argv) !== 2) {
    fwrite(STDERR, "Usage: php setup_initial_locations.php --dry-run|--apply\n"); exit(2);
}

$ignoreAuth = true;
$_GET['site'] = 'default';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require dirname(__DIR__, 2) . '/interface/globals.php';
require dirname(__DIR__) . '/src/Support/Autoloader.php';
\QSystem3\Support\Autoloader::register(dirname(__DIR__) . '/src');

use QSystem3\Infrastructure\AdodbDatabaseAdapter;
use QSystem3\Repository\AdminAuditRepository;
use QSystem3\Repository\LocationRepository;
use QSystem3\Repository\UserLocationRepository;
use QSystem3\Service\LocationAdministrationService;
use QSystem3\Service\OpenEmrStaffEligibility;

$database = new AdodbDatabaseAdapter($GLOBALS['adodb']['db']);
$locations = new LocationRepository($database);
$assignments = new UserLocationRepository($database);
$eligibility = new OpenEmrStaffEligibility($database);
$service = new LocationAdministrationService($database, $locations, $assignments, new AdminAuditRepository($database), $eligibility);
$wantedLocations = [
    'dvmc-bone-joints' => [3, 'DVMCi Bone and Joint Clinic'],
    'santiago-medical-city' => [4, 'Santiago Medical City'],
];
$wantedAssignments = [
    ['ryan', 'provider', 'dvmc-bone-joints'], ['ryan', 'provider', 'santiago-medical-city'],
    ['jop', 'provider', 'dvmc-bone-joints'], ['jop', 'provider', 'santiago-medical-city'],
    ['jona', 'secretary', 'dvmc-bone-joints'],
];

try {
    $plan = [];
    $resolved = [];
    foreach ($wantedLocations as $code => [$facilityId, $name]) {
        $row = $locations->findByCode($code);
        if ($row !== null && ((string)$row['display_name'] !== $name || (string)$row['workflow_type'] !== 'clinic')) {
            throw new RuntimeException("Location identity conflict: {$code}");
        }
        $resolved[$code] = $row;
        if ($row === null) { $plan[] = "create location {$code}"; }
    }
    foreach ($wantedAssignments as [$username, $role, $code]) {
        $eligibility->requireEligible($username, $role);
        $row = $resolved[$code];
        if ($row === null || !$assignments->hasActive($username, (int)$row['id'], $role)) {
            $plan[] = "assign {$username} as {$role} to {$code}";
        }
    }
    fwrite(STDOUT, $plan === [] ? "No changes; initial setup already matches.\n" : "Plan:\n- " . implode("\n- ", $plan) . "\n");
    if ($mode === '--dry-run') { fwrite(STDOUT, "Dry run complete; no writes performed.\n"); exit(0); }
    foreach ($wantedLocations as $code => [$facilityId, $name]) {
        if ($resolved[$code] === null) {
            $service->createLocation($facilityId, $code, null, $code === 'dvmc-bone-joints' ? 10 : 20, 'ryan');
            $resolved[$code] = $locations->findByCode($code);
            fwrite(STDOUT, "Created location {$code}.\n");
        }
    }
    foreach ($wantedAssignments as [$username, $role, $code]) {
        $locationId = (int)$resolved[$code]['id'];
        if (!$assignments->hasActive($username, $locationId, $role)) {
            $service->assign($username, $locationId, $role, 'ryan');
            fwrite(STDOUT, "Assigned {$username} as {$role} to {$code}.\n");
        }
    }
    fwrite(STDOUT, "Initial location setup complete.\n");
} catch (Throwable $exception) {
    $detail = $exception->getPrevious()?->getMessage();
    fwrite(STDERR, 'Setup stopped: ' . $exception->getMessage() . ($detail ? ' (' . $detail . ')' : '') . "\n"); exit(3);
}
