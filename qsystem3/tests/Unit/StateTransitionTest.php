<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use QSystem3\Domain\QueueState;
use QSystem3\Domain\StateTransition;

final class StateTransitionTest extends TestCase
{
    /** @dataProvider validTransitions */
    public function testAllowedTransition(string $from, string $to): void
    {
        StateTransition::assertAllowed($from, $to);
        self::assertTrue(true);
    }

    /** @return array<string, array{string, string}> */
    public static function validTransitions(): array
    {
        return [
            'waiting called' => [QueueState::WAITING, QueueState::CALLED],
            'called completed' => [QueueState::CALLED, QueueState::COMPLETED],
            'called no response' => [QueueState::CALLED, QueueState::NO_RESPONSE],
            'no response waiting' => [QueueState::NO_RESPONSE, QueueState::WAITING],
            'waiting lab' => [QueueState::WAITING, QueueState::AWAITING_LAB_XRAY],
            'called lab' => [QueueState::CALLED, QueueState::AWAITING_LAB_XRAY],
            'lab returned' => [QueueState::AWAITING_LAB_XRAY, QueueState::LAB_XRAY_RETURNED],
            'returned called' => [QueueState::LAB_XRAY_RETURNED, QueueState::CALLED],
            'waiting ASC' => [QueueState::WAITING, QueueState::SENT_TO_ASC],
            'called ASC' => [QueueState::CALLED, QueueState::SENT_TO_ASC],
            'active cancelled' => [QueueState::WAITING, QueueState::CANCELLED],
        ];
    }

    public function testInvalidTransitionIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        StateTransition::assertAllowed(QueueState::COMPLETED, QueueState::WAITING);
    }

    public function testUnknownStateIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        StateTransition::assertAllowed('legacy_status', QueueState::WAITING);
    }
}
