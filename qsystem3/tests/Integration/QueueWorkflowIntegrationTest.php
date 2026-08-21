<?php

declare(strict_types=1);

namespace QSystem3\Tests\Integration;

use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\TestCase;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\ConflictException;
use QSystem3\Domain\QueueState;
use QSystem3\Domain\StaleVersionException;
use QSystem3\Domain\PriorityClass;
use QSystem3\Infrastructure\PdoDatabaseAdapter;
use QSystem3\Repository\AscItemRepository;
use QSystem3\Repository\LocationRepository;
use QSystem3\Repository\PendingPatientRepository;
use QSystem3\Repository\QueueEntryRepository;
use QSystem3\Repository\QueueEventRepository;
use QSystem3\Repository\SchedulerStateRepository;
use QSystem3\Repository\SettingsRepository;
use QSystem3\Service\QueueWorkflowService;
use QSystem3\Service\SchedulerPersistenceService;
use QSystem3\Scheduling\FairScheduler;

final class QueueWorkflowIntegrationTest extends TestCase
{
    private static DatabaseAdapterInterface $database;
    private static QueueEntryRepository $queues;
    private static QueueEventRepository $events;
    private static LocationRepository $locations;
    private static AscItemRepository $ascItems;
    private static QueueWorkflowService $workflow;
    private static SchedulerPersistenceService $scheduler;
    private static PendingPatientRepository $pending;
    private static SettingsRepository $settings;
    private static int $locationId;

    public static function setUpBeforeClass(): void
    {
        $databaseName = (string)getenv('QSYSTEM3_TEST_DB');
        if (!preg_match('/^qsystem3_test_[A-Za-z0-9_]+$/', $databaseName)) {
            self::markTestSkipped('QSYSTEM3_TEST_DB is not a validated disposable database.');
        }

        $root = dirname(__DIR__, 3);
        $sqlconf = [];
        require $root . '/sites/default/sqlconf.php';
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $sqlconf['host'], $sqlconf['port'], $databaseName);
        $pdo = new PDO($dsn, $sqlconf['login'], $sqlconf['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        self::$database = new PdoDatabaseAdapter($pdo);
        self::$events = new QueueEventRepository(self::$database);
        self::$queues = new QueueEntryRepository(self::$database, self::$events);
        self::$locations = new LocationRepository(self::$database);
        self::$ascItems = new AscItemRepository(self::$database);
        self::$pending = new PendingPatientRepository(self::$database);
        self::$settings = new SettingsRepository(self::$database);
        self::$workflow = new QueueWorkflowService(self::$database, self::$queues, self::$ascItems);
        self::$scheduler = new SchedulerPersistenceService(
            self::$database,
            self::$queues,
            new SchedulerStateRepository(self::$database),
            new FairScheduler()
        );
    }

    protected function setUp(): void
    {
        self::$database->execute('DELETE FROM qsystem3_queue_events');
        self::$database->execute('DELETE FROM qsystem3_asc_items');
        self::$database->execute('DELETE FROM qsystem3_queue_entries');
        self::$database->execute('DELETE FROM qsystem3_scheduler_state');
        self::$database->execute('DELETE FROM qsystem3_pending_patients');
        self::$database->execute('DELETE FROM qsystem3_locations');
        self::$locationId = self::$locations->create(9001, 'clinic-a', 'Synthetic Clinic A', 'provider_queue');
    }

    public function testActiveDuplicateAndHistoricalReuse(): void
    {
        $entry = $this->entry(1001, 2001, self::$locationId);
        $id = self::$workflow->checkIn($entry);
        $this->expectException(ConflictException::class);
        self::$workflow->checkIn($entry);

        $row = self::$queues->find($id);
        self::$workflow->complete($id, QueueState::WAITING, (int)$row['version'], 9001);
        $newId = self::$workflow->checkIn($entry);
        self::assertNotSame($id, $newId);
    }

    public function testOtherProviderLocationEntryIsAllowedAndDetectable(): void
    {
        $secondLocation = self::$locations->create(9002, 'clinic-b', 'Synthetic Clinic B', 'provider_queue');
        self::$workflow->checkIn($this->entry(1002, 2001, self::$locationId));
        self::$workflow->checkIn($this->entry(1002, 2002, $secondLocation));

        self::assertCount(2, self::$queues->findOtherActiveEntries(1002));
    }

    public function testPendingPatientAndSettingsRepositories(): void
    {
        $pendingId = self::$pending->create([
            'provider_id' => 2001,
            'location_id' => self::$locationId,
            'language_code' => 'fil',
            'display_name_snapshot' => 'Synthetic Pending Patient',
            'date_of_birth' => null,
            'registration_payload' => ['synthetic' => true],
        ]);
        self::assertSame('pending', self::$pending->find($pendingId)['status']);
        self::$pending->markReviewed($pendingId, 9002, 'approved');
        self::assertSame('approved', self::$pending->find($pendingId)['status']);

        self::$settings->set('maximum_wait_seconds', '3600');
        self::assertSame('3600', self::$settings->get('maximum_wait_seconds'));
        self::assertSame('fallback', self::$settings->get('missing', 'fallback'));
    }

    public function testLabReturnUsesOneEntryAndRejectsRepeat(): void
    {
        $id = self::$workflow->checkIn($this->entry(1003, 2001, self::$locationId));
        $row = self::$queues->find($id);
        self::$workflow->sendToLabXray($id, QueueState::WAITING, (int)$row['version'], 9001, 'laboratory', 'Synthetic request');
        $row = self::$queues->find($id);
        self::assertSame(0, (int)$row['callable']);
        self::$workflow->returnFromLabXray($id, (int)$row['version'], 0, 'kiosk');
        $returned = self::$queues->find($id);
        self::assertSame(QueueState::LAB_XRAY_RETURNED, $returned['state']);
        self::assertSame(1, (int)$returned['callable']);
        self::assertNotNull($returned['lab_sent_at']);
        self::assertNotNull($returned['lab_returned_at']);
        self::assertCount(3, self::$events->forQueueEntry($id));

        $this->expectException(StaleVersionException::class);
        self::$workflow->returnFromLabXray($id, (int)$row['version'], 0, 'kiosk');
    }

    public function testNoResponseRequeueCountsAttempt(): void
    {
        $id = self::$workflow->checkIn($this->entry(1004, 2001, self::$locationId));
        $row = self::$queues->find($id);
        self::$workflow->call($id, (int)$row['version'], 9001);
        $row = self::$queues->find($id);
        self::$workflow->noResponse($id, (int)$row['version'], 9001);
        $row = self::$queues->find($id);
        self::assertSame(1, (int)$row['call_attempt_count']);
        self::$workflow->requeueAfterNoResponse($id, (int)$row['version'], 9001);
        $row = self::$queues->find($id);
        self::assertSame(1, (int)$row['call_attempt_count']);
        self::assertNotNull($row['requeued_at']);
        self::assertSame(QueueState::WAITING, $row['state']);
    }

    public function testInvalidAndStaleTransitionsDoNotAppendEvents(): void
    {
        $id = self::$workflow->checkIn($this->entry(1005, 2001, self::$locationId));
        $row = self::$queues->find($id);
        $eventCount = count(self::$events->forQueueEntry($id));
        try {
            self::$workflow->complete($id, QueueState::CALLED, (int)$row['version'], 9001);
            self::fail('Expected invalid transition.');
        } catch (\Throwable) {
        }
        self::assertSame($eventCount, count(self::$events->forQueueEntry($id)));
        $this->expectException(StaleVersionException::class);
        self::$workflow->call($id, (int)$row['version'] - 1, 9001);
    }

    public function testCompletionAndCancellationPreserveHistory(): void
    {
        $completedId = self::$workflow->checkIn($this->entry(1006, 2001, self::$locationId));
        $row = self::$queues->find($completedId);
        self::$workflow->call($completedId, (int)$row['version'], 9001);
        $row = self::$queues->find($completedId);
        self::$workflow->complete($completedId, QueueState::CALLED, (int)$row['version'], 9001);
        $completed = self::$queues->find($completedId);
        self::assertSame(0, (int)$completed['active']);
        self::assertCount(3, self::$events->forQueueEntry($completedId));

        $cancelledId = self::$workflow->checkIn($this->entry(1007, 2001, self::$locationId));
        $row = self::$queues->find($cancelledId);
        self::$workflow->cancel($cancelledId, QueueState::WAITING, (int)$row['version'], 9002, 'secretary');
        $cancelled = self::$queues->find($cancelledId);
        self::assertSame(0, (int)$cancelled['active']);
        self::assertCount(2, self::$events->forQueueEntry($cancelledId));
    }

    public function testAscTransferIsTransactionalAndUnique(): void
    {
        $id = self::$workflow->checkIn($this->entry(1008, 2001, self::$locationId));
        $row = self::$queues->find($id);
        $ascId = self::$workflow->sendToAsc($id, QueueState::WAITING, (int)$row['version'], 9001, 'Synthetic procedure', 'Synthetic note');
        self::assertGreaterThan(0, $ascId);
        $updated = self::$queues->find($id);
        self::assertSame(QueueState::SENT_TO_ASC, $updated['state']);
        self::assertSame(0, (int)$updated['callable']);
        self::assertNotNull(self::$ascItems->forQueueEntry($id));

        $this->expectException(\Throwable::class);
        self::$workflow->sendToAsc($id, QueueState::WAITING, (int)$updated['version'], 9001, 'Duplicate');
    }

    public function testAscTransferRollsBackWhenQueueUpdateFails(): void
    {
        $id = self::$workflow->checkIn($this->entry(1013, 2001, self::$locationId));
        $row = self::$queues->find($id);
        $failing = new FailingAdapter(self::$database);
        $failingEvents = new QueueEventRepository($failing);
        $failingQueues = new QueueEntryRepository($failing, $failingEvents);
        $failingService = new QueueWorkflowService($failing, $failingQueues, new AscItemRepository($failing));

        try {
            $failingService->sendToAsc($id, QueueState::WAITING, (int)$row['version'], 9001, 'Should rollback');
            self::fail('Expected simulated queue update failure.');
        } catch (\RuntimeException $exception) {
            self::assertSame('simulated queue update failure', $exception->getMessage());
        }

        self::assertNull(self::$ascItems->forQueueEntry($id));
        self::assertSame(QueueState::WAITING, self::$queues->find($id)['state']);
        self::assertCount(1, self::$events->forQueueEntry($id));
    }

    public function testSchedulerPersistsCursorAndScopesProviderLocation(): void
    {
        $first = self::$workflow->checkIn($this->entry(1009, 2001, self::$locationId, PriorityClass::REGULAR));
        $second = self::$workflow->checkIn($this->entry(1010, 2001, self::$locationId, PriorityClass::SENIOR));
        $otherLocation = self::$locations->create(9003, 'clinic-c', 'Synthetic Clinic C', 'provider_queue');
        self::$workflow->checkIn($this->entry(1011, 2001, $otherLocation));

        $called = self::$scheduler->callNext(2001, self::$locationId, 9001, new DateTimeImmutable('2026-08-19 12:00:00'), PriorityClass::DEFAULT_WEIGHTS, 999999);
        self::assertContains((int)$called['id'], [$first, $second]);
        self::assertSame(QueueState::CALLED, $called['state']);
        try {
            self::$scheduler->callNext(2001, self::$locationId, 9001, new DateTimeImmutable('2026-08-19 12:00:00'), PriorityClass::DEFAULT_WEIGHTS, 999999);
            self::fail('Expected the active called slot to block a second call.');
        } catch (ConflictException) {
        }
        self::$workflow->complete((int)$called['id'], QueueState::CALLED, (int)$called['version'], 9001);
        $calledAgain = self::$scheduler->callNext(2001, self::$locationId, 9001, new DateTimeImmutable('2026-08-19 12:00:00'), PriorityClass::DEFAULT_WEIGHTS, 999999);
        self::assertNotSame((int)$called['id'], (int)$calledAgain['id']);
        self::assertSame(QueueState::WAITING, self::$queues->find((int)self::$queues->findOtherActiveEntries(1011)[0]['id'])['state']);
    }

    public function testProviderAndLocationNullsAreRejected(): void
    {
        $this->expectException(ConflictException::class);
        self::$workflow->checkIn($this->entry(1012, null, self::$locationId));
    }

    /** @return array<string, mixed> */
    private function entry(int $pid, ?int $providerId, int $locationId, string $priority = PriorityClass::REGULAR): array
    {
        return [
            'patient_pid' => $pid,
            'provider_id' => $providerId,
            'location_id' => $locationId,
            'priority_class' => $priority,
            'priority_weight' => PriorityClass::DEFAULT_WEIGHTS[$priority],
            'senior_snapshot' => $priority === PriorityClass::SENIOR ? 1 : 0,
            'language_code' => 'en',
            'display_name_snapshot' => 'Synthetic Test Patient ' . $pid,
            'date_of_birth_snapshot' => null,
            'queue_specific_data' => ['synthetic' => true],
            'actor_user_id' => 9001,
        ];
    }
}

final class FailingAdapter implements DatabaseAdapterInterface
{
    public function __construct(private readonly DatabaseAdapterInterface $delegate)
    {
    }

    public function beginTransaction(): void { $this->delegate->beginTransaction(); }
    public function commit(): void { $this->delegate->commit(); }
    public function rollBack(): void { $this->delegate->rollBack(); }
    public function inTransaction(): bool { return $this->delegate->inTransaction(); }
    public function fetchOne(string $sql, array $parameters = []): ?array { return $this->delegate->fetchOne($sql, $parameters); }
    public function fetchAll(string $sql, array $parameters = []): array { return $this->delegate->fetchAll($sql, $parameters); }
    public function lastInsertId(): int { return $this->delegate->lastInsertId(); }

    public function execute(string $sql, array $parameters = []): int
    {
        if (str_contains($sql, 'UPDATE qsystem3_queue_entries SET state')) {
            throw new \RuntimeException('simulated queue update failure');
        }
        return $this->delegate->execute($sql, $parameters);
    }
}
