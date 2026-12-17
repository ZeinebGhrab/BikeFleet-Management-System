<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Catalog\EntityCatalog;
use App\Core\Database;

/** Insertion générique pilotée par EntityCatalog (identifiant auto-incrémenté en transaction). */
final class EntityRepository
{
    public function __construct(private Database $db)
    {
    }

    /**
     * @param array<string,mixed> $values valeurs indexées par colonne SQL
     * @return int identifiant créé
     */
    public function insert(string $entity, array $values): int
    {
        $def = EntityCatalog::get($entity);

        return $this->db->transaction(function () use ($def, $values): int {
            // Table sans identifiant propre (ex. distances, clé composite) : pas de génération.
            $id = $def['id'] === null ? 0 : $this->db->nextId($def['table'], $def['id']);
            $columns = $def['id'] === null ? [] : [$def['id']];
            $params = $def['id'] === null ? [] : [$id];
            foreach ($values as $column => $value) {
                $columns[] = $column;
                $params[] = $value;
            }
            $placeholders = implode(', ', array_map(static fn(int $i): string => '$' . ($i + 1), array_keys($columns)));
            $this->db->execute(
                sprintf('INSERT INTO %s (%s) VALUES (%s)', $def['table'], implode(', ', $columns), $placeholders),
                $params
            );
            return $id;
        });
    }

    /** @return list<array<string,string|null>> dernières lignes (SQL défini dans le catalogue) */
    public function recent(string $entity): array
    {
        return $this->db->all(EntityCatalog::get($entity)['recent']);
    }
}
