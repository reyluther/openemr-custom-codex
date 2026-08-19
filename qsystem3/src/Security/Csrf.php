<?php

declare(strict_types=1);

namespace QSystem3\Security;

use OpenEMR\Common\Csrf\CsrfUtils;

final class Csrf
{
    private const FORM_ID = 'qsystem3';

    public static function token(): string
    {
        if (empty($_SESSION['csrf_private_key'])) {
            $_SESSION['csrf_private_key'] = random_bytes(32);
        }
        return (string)CsrfUtils::collectCsrfToken(self::FORM_ID);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token_form" value="' . Escaper::attribute(self::token()) . '">';
    }

    public static function verify(array $input): bool
    {
        if (empty($_SESSION['csrf_private_key'])) {
            return false;
        }
        return isset($input['csrf_token_form']) && CsrfUtils::verifyCsrfToken((string)$input['csrf_token_form'], self::FORM_ID);
    }
}
