<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class SettingsRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $row = $this->database->fetchOne(
            'SELECT setting_value FROM qsystem3_settings WHERE setting_key = ?',
            [$key]
        );
        return $row['setting_value'] ?? $default;
    }

    public function set(string $key, string $value): void
    {
        $this->database->execute(
            'INSERT INTO qsystem3_settings (setting_key, setting_value, updated_at)
             VALUES (?, ?, NOW(6))
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW(6)',
            [$key, $value]
        );
    }
}
