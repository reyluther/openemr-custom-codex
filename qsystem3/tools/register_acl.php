<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const EXIT_OK = 0;
const EXIT_USAGE = 2;
const EXIT_CONFLICT = 3;
const EXIT_WRITE_FAILURE = 4;
const SECTION_VALUE = 'qsystem3';
const SECTION_NAME = 'QSystem 3';

$mode = $argv[1] ?? '';
if (!in_array($mode, ['--dry-run', '--apply'], true) || count($argv) !== 2) {
    fwrite(STDERR, "Usage: php register_acl.php --dry-run|--apply\n");
    exit(EXIT_USAGE);
}

$ignoreAuth = true;
$_GET['site'] = 'default';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require dirname(__DIR__, 2) . '/interface/globals.php';

use OpenEMR\Gacl\GaclApi;

$objects = [
    'access' => 'Access QSystem 3',
    'provider_queue' => 'Manage own provider queue',
    'secretary' => 'Manage secretary workflows',
    'asc' => 'Manage ASC nursing workflow',
    'audit' => 'View QSystem audit history',
];
$groups = [
    'qsystem_doctors' => 'QSystem Doctors',
    'qsystem_secretaries' => 'QSystem Secretaries',
    'qsystem_asc_nurses' => 'QSystem ASC Nurses',
    'qsystem_auditors' => 'QSystem Auditors',
];
$assignments = [
    'qsystem_doctors' => ['ryan', 'jop'],
    'qsystem_secretaries' => ['jona'],
    'qsystem_asc_nurses' => ['dvmcasc'],
    'qsystem_auditors' => ['ryan'],
];
$permissions = [
    'qsystem_doctors' => ['access', 'provider_queue'],
    'qsystem_secretaries' => ['access', 'secretary'],
    'qsystem_asc_nurses' => ['access', 'asc'],
    'qsystem_auditors' => ['access', 'audit'],
];

$database = $GLOBALS['adodb']['db'];
$gacl = new GaclApi();

function rows(string $sql, array $params = []): array
{
    global $database;
    $result = $database->GetArray($sql, $params);
    return is_array($result) ? $result : [];
}

function row(string $sql, array $params = []): ?array
{
    $result = rows($sql, $params);
    return count($result) === 1 ? $result[0] : null;
}

function conflict(string $message): never
{
    fwrite(STDERR, "CONFLICT: {$message}\n");
    exit(EXIT_CONFLICT);
}

function write_failure(string $message): never
{
    fwrite(STDERR, "WRITE FAILURE: {$message}\n");
    exit(EXIT_WRITE_FAILURE);
}

function validate_named_record(string $table, string $value, string $name): ?array
{
    $matches = rows("SELECT * FROM {$table} WHERE value = ? OR name = ?", [$value, $name]);
    if (count($matches) > 1) {
        conflict("duplicate identity for {$name}");
    }
    if ($matches === []) {
        return null;
    }
    if ((string)$matches[0]['value'] !== $value || (string)$matches[0]['name'] !== $name) {
        conflict("name/value collision for {$name}");
    }
    return $matches[0];
}

/**
 * Validate every existing qsystem3 ACL as an exact managed rule.
 *
 * @param array<string, array<int, string>> $permissions
 * @param array<string, array<string, mixed>|null> $groupRows
 * @return array<string, int> group value to existing ACL ID
 */
function validate_rules(array $permissions, array $groupRows): array
{
    $existingByGroup = [];
    $acls = rows('SELECT * FROM gacl_acl WHERE section_value = ?', [SECTION_VALUE]);
    foreach ($acls as $acl) {
        $aclId = (int)$acl['id'];
        if ((int)$acl['allow'] !== 1 || (int)$acl['enabled'] !== 1 || (string)($acl['return_value'] ?? '') !== '') {
            conflict("ACL {$aclId} is not an enabled allow rule with an empty return value");
        }

        $mappedGroups = rows(
            'SELECT g.id, g.value FROM gacl_aro_groups_map gm JOIN gacl_aro_groups g ON g.id = gm.group_id WHERE gm.acl_id = ?',
            [$aclId]
        );
        $mappedObjects = rows('SELECT section_value, value FROM gacl_aco_map WHERE acl_id = ? ORDER BY value', [$aclId]);
        $directUsers = rows('SELECT value FROM gacl_aro_map WHERE acl_id = ?', [$aclId]);
        $axoGroups = rows('SELECT group_id FROM gacl_axo_groups_map WHERE acl_id = ?', [$aclId]);
        $axos = rows('SELECT value FROM gacl_axo_map WHERE acl_id = ?', [$aclId]);

        if (count($mappedGroups) !== 1 || $directUsers !== [] || $axoGroups !== [] || $axos !== []) {
            conflict("ACL {$aclId} has an unexpected subject or AXO mapping");
        }
        $groupValue = (string)$mappedGroups[0]['value'];
        if (!isset($permissions[$groupValue])) {
            conflict("ACL {$aclId} targets unexpected group {$groupValue}");
        }
        if (isset($existingByGroup[$groupValue])) {
            conflict("duplicate qsystem3 ACL rules for {$groupValue}");
        }
        $actual = [];
        foreach ($mappedObjects as $mappedObject) {
            if ((string)$mappedObject['section_value'] !== SECTION_VALUE) {
                conflict("ACL {$aclId} maps an object outside qsystem3");
            }
            $actual[] = (string)$mappedObject['value'];
        }
        $expected = $permissions[$groupValue];
        sort($actual);
        sort($expected);
        if ($actual !== $expected) {
            conflict("ACL {$aclId} has missing, duplicate, or extra qsystem3 objects");
        }
        if ($groupRows[$groupValue] === null || (int)$groupRows[$groupValue]['id'] !== (int)$mappedGroups[0]['id']) {
            conflict("ACL {$aclId} targets a conflicting group identity");
        }
        $existingByGroup[$groupValue] = $aclId;
    }

    return $existingByGroup;
}

// Complete preflight: no GACL write method is called before every conflict check finishes.
$acoSection = validate_named_record('gacl_aco_sections', SECTION_VALUE, SECTION_NAME);
$aclSection = validate_named_record('gacl_acl_sections', SECTION_VALUE, SECTION_NAME);
$objectRows = [];
foreach ($objects as $value => $name) {
    $matches = rows('SELECT * FROM gacl_aco WHERE (section_value = ? AND value = ?) OR name = ?', [SECTION_VALUE, $value, $name]);
    if (count($matches) > 1) {
        conflict("duplicate object identity for {$value}");
    }
    if ($matches !== [] && (
        (string)$matches[0]['section_value'] !== SECTION_VALUE ||
        (string)$matches[0]['value'] !== $value ||
        (string)$matches[0]['name'] !== $name
    )) {
        conflict("object collision for {$value}");
    }
    $objectRows[$value] = $matches[0] ?? null;
}

$groupRows = [];
foreach ($groups as $value => $name) {
    $groupRows[$value] = validate_named_record('gacl_aro_groups', $value, $name);
}

foreach ($assignments as $usernames) {
    foreach ($usernames as $username) {
        $matches = rows('SELECT username FROM users WHERE username = ?', [$username]);
        if (count($matches) !== 1) {
            conflict("required account does not exist: {$username}");
        }
        $aros = rows('SELECT id FROM gacl_aro WHERE section_value = ? AND value = ?', ['users', $username]);
        if (count($aros) !== 1) {
            conflict("required user ARO does not exist or is duplicated: {$username}");
        }
    }
}

$existingRules = validate_rules($permissions, $groupRows);
$plan = [];
if ($acoSection === null) {
    $plan[] = 'create qsystem3 ACO section';
}
if ($aclSection === null) {
    $plan[] = 'create qsystem3 ACL section';
}
foreach ($objectRows as $value => $existing) {
    if ($existing === null) {
        $plan[] = "create qsystem3/{$value} object";
    }
}
foreach ($groupRows as $value => $existing) {
    if ($existing === null) {
        $plan[] = "create {$groups[$value]} group";
    }
}
foreach ($permissions as $groupValue => $values) {
    if (!isset($existingRules[$groupValue])) {
        $plan[] = "create {$groupValue} rule for " . implode(', ', $values);
    }
}
foreach ($assignments as $groupValue => $usernames) {
    if ($groupRows[$groupValue] === null) {
        foreach ($usernames as $username) {
            $plan[] = "assign {$username} to {$groupValue}";
        }
        continue;
    }
    foreach ($usernames as $username) {
        $membership = rows(
            'SELECT 1 FROM gacl_groups_aro_map m JOIN gacl_aro a ON a.id = m.aro_id WHERE m.group_id = ? AND a.section_value = ? AND a.value = ?',
            [(int)$groupRows[$groupValue]['id'], 'users', $username]
        );
        if ($membership === []) {
            $plan[] = "assign {$username} to {$groupValue}";
        }
    }
}

fwrite(STDOUT, "Preflight passed.\n");
if ($plan === []) {
    fwrite(STDOUT, "Operation plan: no changes; registration already matches the managed design.\n");
} else {
    fwrite(STDOUT, "Operation plan:\n");
    foreach ($plan as $operation) {
        fwrite(STDOUT, "- {$operation}\n");
    }
}
if ($mode === '--dry-run') {
    fwrite(STDOUT, "Dry run complete; no writes performed.\n");
    exit(EXIT_OK);
}

// GaclApi does not provide one reliable transaction spanning all of these operations.
// Preflight minimizes partial writes; every created identifier is logged for exact rollback.
if ($acoSection === null) {
    $id = $gacl->add_object_section(SECTION_NAME, SECTION_VALUE, 100, 0, 'ACO');
    if (!$id) {
        write_failure('could not create ACO section');
    }
    fwrite(STDOUT, "CREATED ACO_SECTION id={$id} value=" . SECTION_VALUE . "\n");
}
if ($aclSection === null) {
    $id = $gacl->add_object_section(SECTION_NAME, SECTION_VALUE, 100, 0, 'ACL');
    if (!$id) {
        write_failure('could not create ACL section');
    }
    fwrite(STDOUT, "CREATED ACL_SECTION id={$id} value=" . SECTION_VALUE . "\n");
}
foreach ($objects as $value => $name) {
    if ($objectRows[$value] === null) {
        $id = $gacl->add_object(SECTION_VALUE, $name, $value, 100, 0, 'ACO');
        if (!$id) {
            write_failure("could not create object {$value}");
        }
        fwrite(STDOUT, "CREATED ACO id={$id} value={$value}\n");
    }
}
foreach ($groups as $value => $name) {
    if ($groupRows[$value] === null) {
        $id = $gacl->add_group($value, $name, $gacl->get_root_group_id(), 'ARO');
        if (!$id) {
            write_failure("could not create group {$value}");
        }
        $groupRows[$value] = ['id' => (int)$id, 'value' => $value, 'name' => $name];
        fwrite(STDOUT, "CREATED ARO_GROUP id={$id} value={$value}\n");
    }
}
foreach ($permissions as $groupValue => $values) {
    if (!isset($existingRules[$groupValue])) {
        $id = $gacl->add_acl([SECTION_VALUE => $values], null, [(int)$groupRows[$groupValue]['id']], null, null, 1, 1, null, 'qsystem3 managed group permission', SECTION_VALUE);
        if (!$id) {
            write_failure("could not create ACL for {$groupValue}");
        }
        fwrite(STDOUT, "CREATED ACL id={$id} group={$groupValue}\n");
    }
}
foreach ($assignments as $groupValue => $usernames) {
    foreach ($usernames as $username) {
        if (!$gacl->add_group_object((int)$groupRows[$groupValue]['id'], 'users', $username, 'ARO')) {
            write_failure("could not assign {$username} to {$groupValue}");
        }
        fwrite(STDOUT, "ENSURED MEMBERSHIP group={$groupValue} user={$username}\n");
    }
}

fwrite(STDOUT, "Registration completed. Managed doctor, secretary, ASC nurse, and auditor memberships were ensured.\n");
exit(EXIT_OK);
