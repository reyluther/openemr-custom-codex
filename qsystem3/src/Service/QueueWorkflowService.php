<?php

declare(strict_types=1);

namespace QSystem3\Service;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\QueueState;
use QSystem3\Infrastructure\Transaction;
use QSystem3\Repository\AscItemRepository;
use QSystem3\Repository\QueueEntryRepository;

final class QueueWorkflowService
{
    public function __construct(
        private readonly DatabaseAdapterInterface $database,
        private readonly QueueEntryRepository $queues,
        private readonly AscItemRepository $ascItems,
    ) {
    }

    public function checkIn(array $entry): int
    {
        return $this->queues->createActiveEntry($entry);
    }

    public function call(int $id, int $version, int $actorId, string $actorType = 'provider'): void
    {
        $this->queues->transition($id, QueueState::WAITING, QueueState::CALLED, $version, $actorId, $actorType, 'call');
    }

    public function complete(int $id, string $fromState, int $version, int $actorId, string $actorType = 'provider'): void
    {
        $this->queues->transition($id, $fromState, QueueState::COMPLETED, $version, $actorId, $actorType, 'complete');
    }

    public function noResponse(int $id, int $version, int $actorId, string $actorType = 'provider'): void
    {
        $this->queues->transition($id, QueueState::CALLED, QueueState::NO_RESPONSE, $version, $actorId, $actorType, 'no_response');
    }

    public function requeueAfterNoResponse(int $id, int $version, int $actorId, string $actorType = 'provider'): void
    {
        $this->queues->transition($id, QueueState::NO_RESPONSE, QueueState::WAITING, $version, $actorId, $actorType, 'requeue');
    }

    public function reorder(int $id, int $version, int $providerId, int $locationId, string $direction, int $actorId): void
    {
        $this->queues->reorder($id,$version,$providerId,$locationId,$direction,$actorId);
    }

    public function sendToLabXray(int $id, string $fromState, int $version, int $actorId, string $category, ?string $label = null, string $actorType = 'provider'): void
    {
        if (!in_array($category, ['laboratory', 'xray'], true) || ($label !== null && mb_strlen($label) > 120)) {
            throw new \InvalidArgumentException('Invalid laboratory/X-ray request.');
        }
        $this->queues->transition($id, $fromState, QueueState::AWAITING_LAB_XRAY, $version, $actorId, $actorType,
            'send_to_lab_xray', ['request_category' => $category, 'request_label' => $label]);
    }

    public function returnFromLabXray(int $id, int $version, int $actorId, string $actorType = 'kiosk'): void
    {
        $this->queues->transition($id, QueueState::AWAITING_LAB_XRAY, QueueState::LAB_XRAY_RETURNED, $version, $actorId, $actorType, 'return_from_lab_xray');
    }

    public function cancel(int $id, string $fromState, int $version, int $actorId, string $actorType): void
    {
        $this->queues->transition($id, $fromState, QueueState::CANCELLED, $version, $actorId, $actorType, 'cancel');
    }

    public function sendToAsc(int $id, string $fromState, int $version, int $actorId, string $procedureName, ?string $notes = null, string $actorType = 'provider'): int
    {
        $procedureName = trim($procedureName); $notes = trim((string)$notes) ?: null;
        if ($procedureName === '' || mb_strlen($procedureName) > 150 || ($notes !== null && mb_strlen($notes) > 500)) {
            throw new \InvalidArgumentException('Invalid ASC procedure details.');
        }
        return Transaction::run($this->database, function () use ($id, $fromState, $version, $actorId, $procedureName, $notes, $actorType): int {
            $this->queues->lockAndValidate($id, $fromState, $version);
            $ascId = $this->ascItems->createInTransaction($id, $procedureName, $notes);
            $this->queues->transitionLocked($id, $fromState, QueueState::SENT_TO_ASC, $version, $actorId, $actorType, 'send_to_asc');
            return $ascId;
        });
    }
}
