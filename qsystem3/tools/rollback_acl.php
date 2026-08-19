<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const EXIT_OK = 0;
const EXIT_USAGE = 2;
const EXIT_REFUSED = 3;
const EXIT_WRITE_FAILURE = 4;
const CONFIRMATION = 'REMOVE-QSYSTEM3-ACL';

$manifestPath = null;
$execute = false;
$confirmed = false;
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--manifest=')) {
        $manifestPath = substr($argument, strlen('--manifest='));
    } elseif ($argument === '--execute') {
        $execute = true;
    } elseif ($argument === '--confirm=' . CONFIRMATION) {
        $confirmed = true;
    } else {
        fwrite(STDERR, "Unknown argument: {$argument}\n");
        exit(EXIT_USAGE);
    }
}
if ($manifestPath === null || $manifestPath === '') {
    fwrite(STDERR, "Usage: php rollback_acl.php --manifest=/private/checkpoint/rollback-manifest.json [--execute --confirm=" . CONFIRMATION . "]\n");
    exit(EXIT_USAGE);
}
if ($execute && !$confirmed) {
    fwrite(STDERR, "Destructive execution requires --confirm=" . CONFIRMATION . "\n");
    exit(EXIT_USAGE);
}

$rawManifest = @file_get_contents($manifestPath);
$manifest = is_string($rawManifest) ? json_decode($rawManifest, true) : null;
if (!is_array($manifest) || ($manifest['format'] ?? null) !== 1 || ($manifest['site'] ?? null) !== 'default') {
    fwrite(STDERR, "Invalid or unsupported rollback manifest.\n");
    exit(EXIT_USAGE);
}

$ignoreAuth = true;
$_GET['site'] = 'default';
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require dirname(__DIR__, 2) . '/interface/globals.php';

use OpenEMR\Gacl\GaclApi;

$database = $GLOBALS['adodb']['db'];
$gacl = new GaclApi();

function result_rows(string $sql, array $params = []): array
{
    global $database;
    $result = $database->GetArray($sql, $params);
    return is_array($result) ? $result : [];
}

function refuse(string $message): never
{
    fwrite(STDERR, "REFUSED: {$message}\n");
    exit(EXIT_REFUSED);
}

function require_exact_row(string $table, int $id, string $value, ?string $name = null): array
{
    $rows = result_rows("SELECT * FROM {$table} WHERE id = ?", [$id]);
    if (count($rows) !== 1 || (string)$rows[0]['value'] !== $value || ($name !== null && (string)$rows[0]['name'] !== $name)) {
        refuse("manifest identity does not match {$table} id {$id}");
    }
    return $rows[0];
}

$acoSection = $manifest['aco_section'] ?? [];
$aclSection = $manifest['acl_section'] ?? [];
require_exact_row('gacl_aco_sections', (int)($acoSection['id'] ?? 0), 'qsystem3', 'QSystem 3');
require_exact_row('gacl_acl_sections', (int)($aclSection['id'] ?? 0), 'qsystem3', 'QSystem 3');

$objectIds = $manifest['objects'] ?? [];
$expectedObjects = ['access', 'provider_queue', 'secretary', 'audit'];
if (array_keys($objectIds) !== $expectedObjects) {
    refuse('manifest object list is not the exact managed set');
}
foreach ($objectIds as $value => $id) {
    $object = require_exact_row('gacl_aco', (int)$id, $value);
    if ((string)$object['section_value'] !== 'qsystem3') {
        refuse("object {$value} is outside qsystem3");
    }
}
$sectionObjects = result_rows('SELECT id FROM gacl_aco WHERE section_value = ?', ['qsystem3']);
$actualObjectIds = array_map('intval', array_column($sectionObjects, 'id'));
$recordedObjectIds = array_map('intval', array_values($objectIds));
sort($actualObjectIds);
sort($recordedObjectIds);
if ($actualObjectIds !== $recordedObjectIds) {
    refuse('qsystem3 section contains an unexpected or missing object');
}

$groupIds = $manifest['groups'] ?? [];
$expectedGroups = ['qsystem_doctors', 'qsystem_secretaries', 'qsystem_auditors'];
if (array_keys($groupIds) !== $expectedGroups) {
    refuse('manifest group list is not the exact managed set');
}
foreach ($groupIds as $value => $id) {
    require_exact_row('gacl_aro_groups', (int)$id, $value);
}

$recordedRules = $manifest['acl_rules'] ?? [];
$aclIds = array_map(static fn(array $rule): int => (int)($rule['id'] ?? 0), $recordedRules);
sort($aclIds);
$actualAclRows = result_rows('SELECT id FROM gacl_acl WHERE section_value = ? ORDER BY id', ['qsystem3']);
$actualAclIds = array_map('intval', array_column($actualAclRows, 'id'));
if ($aclIds !== $actualAclIds) {
    refuse('qsystem3 ACL rule IDs differ from the recorded manifest');
}
foreach ($recordedRules as $recordedRule) {
    $aclId = (int)($recordedRule['id'] ?? 0);
    $aclRow = result_rows('SELECT allow, enabled, COALESCE(return_value, "") AS return_value FROM gacl_acl WHERE id = ?', [$aclId]);
    if (count($aclRow) !== 1 || (int)$aclRow[0]['allow'] !== 1 || (int)$aclRow[0]['enabled'] !== 1 || (string)$aclRow[0]['return_value'] !== '') {
        refuse("ACL {$aclId} attributes differ from the recorded rule");
    }
    $outsideObjects = result_rows('SELECT 1 FROM gacl_aco_map WHERE acl_id = ? AND section_value <> ?', [$aclId, 'qsystem3']);
    $unexpectedGroups = result_rows(
        'SELECT 1 FROM gacl_aro_groups_map WHERE acl_id = ? AND group_id NOT IN (?, ?, ?)',
        [$aclId, ...array_map('intval', array_values($groupIds))]
    );
    $directUsers = result_rows('SELECT 1 FROM gacl_aro_map WHERE acl_id = ?', [$aclId]);
    $axos = result_rows('SELECT 1 FROM gacl_axo_map WHERE acl_id = ?', [$aclId]);
    $axoGroups = result_rows('SELECT 1 FROM gacl_axo_groups_map WHERE acl_id = ?', [$aclId]);
    if ($outsideObjects !== [] || $unexpectedGroups !== [] || $directUsers !== [] || $axos !== [] || $axoGroups !== []) {
        refuse("ACL {$aclId} contains an unexpected relationship");
    }
    $mappedGroups = array_map('intval', array_column(result_rows('SELECT group_id FROM gacl_aro_groups_map WHERE acl_id = ?', [$aclId]), 'group_id'));
    $mappedObjects = array_map('intval', array_column(result_rows(
        'SELECT o.id FROM gacl_aco_map m JOIN gacl_aco o ON o.section_value = m.section_value AND o.value = m.value WHERE m.acl_id = ?',
        [$aclId]
    ), 'id'));
    $expectedMappedGroups = [(int)($recordedRule['group_id'] ?? 0)];
    $expectedMappedObjects = array_map('intval', $recordedRule['object_ids'] ?? []);
    sort($mappedGroups);
    sort($mappedObjects);
    sort($expectedMappedObjects);
    if ($mappedGroups !== $expectedMappedGroups || $mappedObjects !== $expectedMappedObjects) {
        refuse("ACL {$aclId} mappings differ from the recorded rule");
    }
}

$recordedMemberships = [];
foreach (($manifest['memberships'] ?? []) as $membership) {
    $key = (int)$membership['group_id'] . ':' . (int)$membership['aro_id'];
    $recordedMemberships[$key] = (string)$membership['username'];
    $matches = result_rows(
        'SELECT 1 FROM gacl_groups_aro_map m JOIN gacl_aro a ON a.id = m.aro_id WHERE m.group_id = ? AND m.aro_id = ? AND a.section_value = ? AND a.value = ?',
        [(int)$membership['group_id'], (int)$membership['aro_id'], 'users', (string)$membership['username']]
    );
    if (count($matches) !== 1) {
        refuse("recorded membership {$key} is missing or changed");
    }
}
$actualMemberships = result_rows(
    'SELECT group_id, aro_id FROM gacl_groups_aro_map WHERE group_id IN (?, ?, ?)',
    array_map('intval', array_values($groupIds))
);
foreach ($actualMemberships as $membership) {
    $key = (int)$membership['group_id'] . ':' . (int)$membership['aro_id'];
    if (!isset($recordedMemberships[$key])) {
        refuse("managed group contains unexpected membership {$key}");
    }
}

$otherGroupRules = result_rows(
    'SELECT gm.acl_id, gm.group_id FROM gacl_aro_groups_map gm JOIN gacl_acl a ON a.id = gm.acl_id WHERE gm.group_id IN (?, ?, ?) AND a.section_value <> ?',
    [...array_map('intval', array_values($groupIds)), 'qsystem3']
);
if ($otherGroupRules !== []) {
    refuse('managed group is referenced by an ACL outside qsystem3');
}

fwrite(STDOUT, "Rollback preflight passed. Exact plan:\n");
foreach (array_reverse($manifest['memberships']) as $membership) {
    fwrite(STDOUT, "- remove recorded membership group_id={$membership['group_id']} user={$membership['username']}\n");
}
foreach (array_reverse($aclIds) as $aclId) {
    fwrite(STDOUT, "- remove qsystem3 ACL id={$aclId}\n");
}
foreach (array_reverse($groupIds) as $value => $id) {
    fwrite(STDOUT, "- remove qsystem3 group id={$id} value={$value}\n");
}
foreach (array_reverse($objectIds) as $value => $id) {
    fwrite(STDOUT, "- remove qsystem3 object id={$id} value={$value}\n");
}
fwrite(STDOUT, "- remove qsystem3 ACO and ACL sections\n");

if (!$execute) {
    fwrite(STDOUT, "Dry run complete; no writes performed.\n");
    exit(EXIT_OK);
}

foreach (array_reverse($manifest['memberships']) as $membership) {
    if (!$gacl->del_group_object((int)$membership['group_id'], 'users', (string)$membership['username'], 'ARO')) {
        fwrite(STDERR, "Failed removing a recorded membership.\n");
        exit(EXIT_WRITE_FAILURE);
    }
}
foreach (array_reverse($aclIds) as $aclId) {
    if (!$gacl->del_acl($aclId)) {
        fwrite(STDERR, "Failed removing ACL {$aclId}.\n");
        exit(EXIT_WRITE_FAILURE);
    }
}
foreach (array_reverse($groupIds) as $id) {
    if (!$gacl->del_group((int)$id, true, 'ARO')) {
        fwrite(STDERR, "Failed removing group {$id}.\n");
        exit(EXIT_WRITE_FAILURE);
    }
}
foreach (array_reverse($objectIds) as $id) {
    if (!$gacl->del_object((int)$id, 'ACO', false)) {
        fwrite(STDERR, "Failed removing object {$id}.\n");
        exit(EXIT_WRITE_FAILURE);
    }
}
if (!$gacl->del_object_section((int)$acoSection['id'], 'ACO', false) || !$gacl->del_object_section((int)$aclSection['id'], 'ACL', false)) {
    fwrite(STDERR, "Failed removing a qsystem3 section.\n");
    exit(EXIT_WRITE_FAILURE);
}

fwrite(STDOUT, "Recorded qsystem3 ACL state removed.\n");
exit(EXIT_OK);
