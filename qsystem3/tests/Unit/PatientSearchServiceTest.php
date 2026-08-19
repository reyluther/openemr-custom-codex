<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use QSystem3\Service\PatientSearchService;
use QSystem3\Tests\Support\FakeDatabaseAdapter;

final class PatientSearchServiceTest extends TestCase
{
    public function testPidSearchUsesPreparedParameterAndAllowListedResultFields(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults[] = [[
            'pid' => 42, 'fname' => 'Ana', 'mname' => 'Q', 'lname' => 'Santos',
            'date_of_birth' => '1980-01-02', 'sex' => 'Female', 'city' => 'Manila',
            'state' => 'NCR', 'phone_home' => '5551112222', 'phone_cell' => '',
            'ss' => 'must not escape', 'financial_id' => 'must not escape',
        ]];

        $results = (new PatientSearchService($db))->search(['pid' => '42']);

        self::assertSame([42], $db->queries[0]['parameters']);
        self::assertStringContainsString('p.pid = ?', $db->queries[0]['sql']);
        self::assertSame(
            ['pid', 'full_name', 'date_of_birth', 'age', 'sex', 'city', 'state', 'phone'],
            array_keys($results[0])
        );
        self::assertSame('•••-•••-2222', $results[0]['phone']);
    }

    public function testNameSearchIsPrefixBoundedAndHasFixedLimit(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults[] = [];
        (new PatientSearchService($db))->search(['last_name' => 'Bor', 'page' => '2']);

        self::assertSame(['Bor%'], $db->queries[0]['parameters']);
        self::assertStringContainsString('LIMIT 25 OFFSET 25', $db->queries[0]['sql']);
    }

    /** @dataProvider invalidNames */
    public function testShortAndWildcardNamesAreRejected(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PatientSearchService(new FakeDatabaseAdapter()))->search(['first_name' => $value]);
    }

    public static function invalidNames(): array
    {
        return [['A'], ['%'], ['__'], ['A%']];
    }

    public function testDobSearchMustBeExactDate(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults[] = [];
        (new PatientSearchService($db))->search(['dob' => '1990-05-06']);
        self::assertSame(['1990-05-06'], $db->queries[0]['parameters']);
    }
}
