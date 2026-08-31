<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class OperativeTechniqueTemplateRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function all(): array
    {
        return $this->database->fetchAll(
            'SELECT id, title, technique_text FROM qsystem3_operative_technique_templates ORDER BY updated_at DESC, title'
        );
    }

    public function save(string $title, string $text, string $username): array
    {
        $title = trim((string)preg_replace('/\s+/u', ' ', $title));
        $text = trim($text);
        if ($title === '' || mb_strlen($title) > 120 || $text === '' || mb_strlen($text) > 2000) {
            throw new \InvalidArgumentException('Operative technique template is invalid.');
        }
        $normalized = mb_strtolower($title);
        $this->database->execute(
            'INSERT INTO qsystem3_operative_technique_templates
                (title, normalized_title, technique_text, created_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, NOW(6), NOW(6))
             ON DUPLICATE KEY UPDATE title = VALUES(title), technique_text = VALUES(technique_text), updated_at = NOW(6)',
            [$title, $normalized, $text, $username]
        );
        $row = $this->database->fetchOne(
            'SELECT id, title, technique_text FROM qsystem3_operative_technique_templates WHERE normalized_title = ? LIMIT 1',
            [$normalized]
        );
        if ($row === null) throw new \RuntimeException('Operative technique template could not be loaded.');
        return $row;
    }

    public function delete(int $id): void
    {
        if ($id < 1) throw new \InvalidArgumentException('Operative technique template is invalid.');
        $this->database->execute('DELETE FROM qsystem3_operative_technique_templates WHERE id = ?', [$id]);
    }
}
