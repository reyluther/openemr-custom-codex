<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class OrStaffNameRepository
{
    public const ANESTHESIOLOGIST = 'anesthesiologist';
    public const OR_STAFF = 'or_staff';

    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function names(string $category): array
    {
        $this->requireCategory($category);
        return array_values(array_map(
            static fn(array $row): string => (string)$row['display_name'],
            $this->database->fetchAll('SELECT display_name FROM qsystem3_or_staff_names WHERE name_category = ? ORDER BY last_used_at DESC, display_name', [$category])
        ));
    }

    public function remember(string $category, string $name, string $username): void
    {
        $this->requireCategory($category);
        $name = trim((string)preg_replace('/\s+/u', ' ', $name));
        if ($name === '') return;
        if (mb_strlen($name) > 120) throw new \InvalidArgumentException('OR staff name is too long.');
        $normalized = mb_strtolower($name);
        $this->database->execute(
            'INSERT INTO qsystem3_or_staff_names (name_category, display_name, normalized_name, created_by, created_at, last_used_at)
             VALUES (?, ?, ?, ?, NOW(6), NOW(6))
             ON DUPLICATE KEY UPDATE display_name = VALUES(display_name), last_used_at = NOW(6)',
            [$category, $name, $normalized, $username]
        );
    }

    public function delete(string $category, string $name): void
    {
        $this->requireCategory($category);
        $normalized = mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $name)));
        if ($normalized === '' || mb_strlen($normalized) > 120) throw new \InvalidArgumentException('OR staff name is invalid.');
        $this->database->execute(
            'DELETE FROM qsystem3_or_staff_names WHERE name_category = ? AND normalized_name = ?',
            [$category, $normalized]
        );
    }

    private function requireCategory(string $category): void
    {
        if (!in_array($category, [self::ANESTHESIOLOGIST, self::OR_STAFF], true)) throw new \InvalidArgumentException();
    }
}
