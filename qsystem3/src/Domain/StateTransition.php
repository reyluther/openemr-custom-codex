<?php

declare(strict_types=1);

namespace QSystem3\Domain;

use InvalidArgumentException;

final class StateTransition
{
    /** @var array<string, list<string>> */
    private const ALLOWED = [
        QueueState::WAITING => [
            QueueState::CALLED,
            QueueState::AWAITING_LAB_XRAY,
            QueueState::SENT_TO_ASC,
            QueueState::CANCELLED,
        ],
        QueueState::CALLED => [
            QueueState::COMPLETED,
            QueueState::NO_RESPONSE,
            QueueState::AWAITING_LAB_XRAY,
            QueueState::SENT_TO_ASC,
            QueueState::CANCELLED,
        ],
        QueueState::NO_RESPONSE => [
            QueueState::WAITING,
            QueueState::CANCELLED,
        ],
        QueueState::AWAITING_LAB_XRAY => [
            QueueState::LAB_XRAY_RETURNED,
            QueueState::CANCELLED,
        ],
        QueueState::LAB_XRAY_RETURNED => [
            QueueState::CALLED,
            QueueState::CANCELLED,
        ],
        QueueState::SENT_TO_ASC => [
            QueueState::COMPLETED,
            QueueState::CANCELLED,
        ],
        QueueState::COMPLETED => [],
        QueueState::CANCELLED => [],
    ];

    /** @return list<string> */
    public static function allowedFrom(string $state): array
    {
        return self::ALLOWED[$state] ?? throw new InvalidArgumentException('Unknown queue state: ' . $state);
    }

    public static function assertAllowed(string $from, string $to): void
    {
        if (!in_array($to, self::allowedFrom($from), true)) {
            throw new InvalidArgumentException(sprintf('Invalid queue transition: %s -> %s.', $from, $to));
        }
    }
}
