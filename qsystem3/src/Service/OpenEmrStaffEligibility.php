<?php

declare(strict_types=1);

namespace QSystem3\Service;

use OpenEMR\Gacl\Gacl;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\AssignmentRole;

final class OpenEmrStaffEligibility
{
    private $permission;

    public function __construct(private readonly DatabaseAdapterInterface $database, ?callable $permission = null)
    {
        $this->permission = $permission ?? static function (string $username, string $permission): bool {
            static $gacl;
            $gacl ??= new Gacl();
            return $gacl->acl_check('qsystem3', $permission, 'users', $username) === true;
        };
    }

    public function requireEligible(string $username, string $role): array
    {
        $role = AssignmentRole::requireValid($role);
        $username = trim($username);
        if ($username === '') {
            throw new \InvalidArgumentException('Username is required.');
        }
        $user = $this->database->fetchOne(
            'SELECT id, username, fname, lname, active, authorized, calendar FROM users WHERE username = ? LIMIT 1',
            [$username]
        );
        if ($user === null || (int)$user['active'] !== 1) {
            throw new \InvalidArgumentException('The OpenEMR account does not exist or is inactive.');
        }
        $permission = match ($role) {
            AssignmentRole::PROVIDER => 'provider_queue',
            AssignmentRole::SECRETARY => 'secretary',
            AssignmentRole::ASC_NURSE => 'asc',
            AssignmentRole::ADMINISTRATOR => 'audit',
        };
        if (!(bool)($this->permission)($username, 'access') || !(bool)($this->permission)($username, $permission)) {
            throw new \InvalidArgumentException('The account lacks the required qsystem3 functional role.');
        }
        $requiredGroup = match ($role) {
            AssignmentRole::PROVIDER => 'qsystem_doctors',
            AssignmentRole::SECRETARY => 'qsystem_secretaries',
            AssignmentRole::ASC_NURSE => 'qsystem_asc_nurses',
            AssignmentRole::ADMINISTRATOR => 'qsystem_auditors',
        };
        $membership = $this->database->fetchOne(
            'SELECT 1 FROM gacl_groups_aro_map m
             JOIN gacl_aro a ON a.id = m.aro_id
             JOIN gacl_aro_groups g ON g.id = m.group_id
             WHERE a.section_value = ? AND a.value = ? AND g.value = ? LIMIT 1',
            ['users', $username, $requiredGroup]
        );
        if ($membership === null) {
            throw new \InvalidArgumentException('The account is not a member of the required qsystem3 group.');
        }
        if ($role === AssignmentRole::PROVIDER && ((int)$user['authorized'] !== 1 || (int)$user['calendar'] !== 1)) {
            throw new \InvalidArgumentException('Provider assignments require authorized provider and calendar configuration.');
        }
        if (in_array($role, [AssignmentRole::SECRETARY, AssignmentRole::ASC_NURSE], true) && ((int)$user['authorized'] === 1 || (int)$user['calendar'] === 1)) {
            throw new \InvalidArgumentException('Secretary assignments require a non-provider, non-calendar account.');
        }
        return $user;
    }

    public function eligible(string $role): array
    {
        $role=AssignmentRole::requireValid($role);
        $group=match($role){AssignmentRole::PROVIDER=>'qsystem_doctors',AssignmentRole::SECRETARY=>'qsystem_secretaries',AssignmentRole::ASC_NURSE=>'qsystem_asc_nurses',AssignmentRole::ADMINISTRATOR=>'qsystem_auditors'};
        $capability=$role===AssignmentRole::PROVIDER?'u.authorized=1 AND u.calendar=1':(in_array($role,[AssignmentRole::SECRETARY,AssignmentRole::ASC_NURSE],true)?'u.authorized=0 AND u.calendar=0':'1=1');
        return $this->database->fetchAll(
            "SELECT DISTINCT u.id,u.username,u.fname,u.lname,u.active,u.authorized,u.calendar
             FROM users u JOIN gacl_aro a ON a.section_value='users' AND BINARY a.value=BINARY u.username
             JOIN gacl_groups_aro_map m ON m.aro_id=a.id JOIN gacl_aro_groups g ON g.id=m.group_id
             WHERE u.active=1 AND g.value=? AND {$capability} ORDER BY u.lname,u.fname,u.username",
            [$group]
        );
    }
}
