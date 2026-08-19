<?php

declare(strict_types=1);

namespace QSystem3\Security;

final class Csrf
{
    private const FORM_ID = 'qsystem3';
    private const SESSION_KEY = 'qsystem3_csrf_private_key';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = random_bytes(32);
        }
        return substr(hash_hmac('sha256', self::FORM_ID, $_SESSION[self::SESSION_KEY]), 0, 40);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token_form" value="' . Escaper::attribute(self::token()) . '">';
    }

    public static function verify(array $input): bool
    {
        if (empty($_SESSION[self::SESSION_KEY]) || !isset($input['csrf_token_form'])) {
            return false;
        }
        return hash_equals(self::token(), (string)$input['csrf_token_form']);
    }
}
