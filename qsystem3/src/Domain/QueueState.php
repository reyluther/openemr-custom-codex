<?php

declare(strict_types=1);

namespace QSystem3\Domain;

final class QueueState
{
    public const WAITING = 'waiting';
    public const CALLED = 'called';
    public const NO_RESPONSE = 'no_response';
    public const AWAITING_LAB_XRAY = 'awaiting_lab_xray';
    public const LAB_XRAY_RETURNED = 'lab_xray_returned';
    public const SENT_TO_ASC = 'sent_to_asc';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::WAITING,
            self::CALLED,
            self::NO_RESPONSE,
            self::AWAITING_LAB_XRAY,
            self::LAB_XRAY_RETURNED,
            self::SENT_TO_ASC,
            self::COMPLETED,
            self::CANCELLED,
        ];
    }

    public static function isActive(string $state): bool
    {
        return !in_array($state, [self::COMPLETED, self::CANCELLED], true);
    }
}
