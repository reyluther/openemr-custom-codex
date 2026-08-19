<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Security\Csrf;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        unset($_SESSION['qsystem3_csrf_private_key']);
    }

    protected function tearDown(): void
    {
        unset($_SESSION['qsystem3_csrf_private_key']);
    }

    public function testGeneratedTokenVerifiesAcrossRequests(): void
    {
        $token = Csrf::token();

        self::assertSame(40, strlen($token));
        self::assertTrue(Csrf::verify(['csrf_token_form' => $token]));
    }

    public function testMissingOrInvalidTokenIsRejected(): void
    {
        Csrf::token();

        self::assertFalse(Csrf::verify([]));
        self::assertFalse(Csrf::verify(['csrf_token_form' => str_repeat('x', 40)]));
    }
}
