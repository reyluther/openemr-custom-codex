<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (($argv[1] ?? '') !== '--apply' || count($argv) !== 2) {
    fwrite(STDERR, "Usage: QSYSTEM3_ASC_PASSWORD=... php provision_dvmc_asc_account.php --apply\n");
    exit(2);
}
$password = getenv('QSYSTEM3_ASC_PASSWORD');
if (!is_string($password) || $password === '') {
    fwrite(STDERR, "QSYSTEM3_ASC_PASSWORD is required.\n");
    exit(2);
}

$ignoreAuth = true;
$_GET['site'] = 'default';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require dirname(__DIR__, 2) . '/interface/globals.php';

use OpenEMR\Common\Auth\AuthHash;
use OpenEMR\Gacl\GaclApi;

const ASC_USERNAME = 'dvmcasc';
$database = $GLOBALS['adodb']['db'];
$location = $database->GetRow("SELECT l.id, l.openemr_facility_id, f.name FROM qsystem3_locations l JOIN facility f ON f.id=l.openemr_facility_id WHERE l.location_code=? AND l.active=1 LIMIT 1", ['dvmc']);
if (!is_array($location) || (int)($location['id'] ?? 0) < 1) {
    fwrite(STDERR, "Active DVMC qsystem3 location not found.\n");
    exit(3);
}
$existing = $database->GetRow('SELECT id, active, authorized, calendar FROM users WHERE BINARY username=? LIMIT 1', [ASC_USERNAME]);
$database->StartTrans();
try {
    if (!is_array($existing) || empty($existing['id'])) {
        $database->Execute(
            'INSERT INTO users (username, authorized, fname, lname, facility, facility_id, active, calendar, main_menu_role, patient_menu_role) VALUES (?, 0, ?, ?, ?, ?, 1, 0, ?, ?)',
            [ASC_USERNAME, 'DVMC', 'ASC Kiosk', (string)$location['name'], (int)$location['openemr_facility_id'], 'standard', 'standard']
        );
        $userId = (int)$database->Insert_ID();
    } else {
        $userId = (int)$existing['id'];
        if ((int)$existing['active'] !== 1 || (int)$existing['authorized'] !== 0 || (int)$existing['calendar'] !== 0) {
            throw new RuntimeException('Existing dvmcasc account conflicts with the restricted account design.');
        }
    }
    $hash = (new AuthHash())->passwordHash($password);
    $password = '';
    if (!is_string($hash) || $hash === '') throw new RuntimeException('Password hashing failed.');
    $secure = privQuery('SELECT id FROM users_secure WHERE id=? LIMIT 1', [$userId]);
    if (is_array($secure) && !empty($secure['id'])) {
        privStatement('UPDATE users_secure SET password=?, last_update_password=NOW(), login_fail_counter=0, last_login_fail=NULL, auto_block_emailed=0 WHERE id=?', [$hash, $userId]);
    } else {
        privStatement('INSERT INTO users_secure (id, username, password, last_update_password) VALUES (?, ?, ?, NOW())', [$userId, ASC_USERNAME, $hash]);
    }
    $authGroup = $database->GetRow('SELECT id FROM groups WHERE BINARY user=BINARY ? LIMIT 1', [ASC_USERNAME]);
    if (!is_array($authGroup) || empty($authGroup['id'])) {
        $database->Execute('INSERT INTO groups (name, user) VALUES (?, ?)', ['Default', ASC_USERNAME]);
    }
    $assignment = $database->GetRow("SELECT id FROM qsystem3_user_locations WHERE username=? AND location_id=? AND assignment_role='asc_nurse' AND active=1 LIMIT 1", [ASC_USERNAME, (int)$location['id']]);
    if (!is_array($assignment) || empty($assignment['id'])) {
        $database->Execute("INSERT INTO qsystem3_user_locations (username,location_id,assignment_role,active,version,created_by,created_at,updated_by,updated_at) VALUES (?,?,'asc_nurse',1,1,?,NOW(6),?,NOW(6))", [ASC_USERNAME, (int)$location['id'], 'provision_dvmc_asc', 'provision_dvmc_asc']);
    }
    $database->CompleteTrans();
    if ($database->HasFailedTrans()) throw new RuntimeException('Database transaction failed.');

    $aro = $database->GetRow("SELECT id FROM gacl_aro WHERE section_value='users' AND BINARY value=BINARY ? LIMIT 1", [ASC_USERNAME]);
    if (!is_array($aro) || empty($aro['id'])) {
        $created = (new GaclApi())->add_object('users', 'DVMC ASC Kiosk', ASC_USERNAME, 10, 0, 'ARO');
        if (!$created) throw new RuntimeException('OpenEMR ACL identity could not be created.');
    }
    fwrite(STDOUT, "Provisioned restricted account dvmcasc for DVMC ASC.\n");
} catch (Throwable $exception) {
    $password = '';
    $database->FailTrans();
    $database->CompleteTrans();
    fwrite(STDERR, "Provisioning failed: " . $exception->getMessage() . "\n");
    exit(4);
}
