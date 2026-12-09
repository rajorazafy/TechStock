<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use Throwable;

class Category
{
    /** @var SimplePdo */
    private $db;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(SimplePdo $db, AuditLog $auditLog)
    {
        $this->db = $db;
        $this->auditLog = $auditLog;
    }

    /** @return array<int,array{id:int,name:string,product_count:int}> */
    public function all(): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.name, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id, c.name
             ORDER BY c.name COLLATE NOCASE'
        );
    }

    /** @return array<int,array{id:int,name:string}> */
    public function options(): array
    {
        return $this->db->fetchAll('SELECT id, name FROM categories ORDER BY name COLLATE NOCASE');
    }

    /** @return mixed la catégorie, ou null si elle n'existe pas */
    public function find(int $id)
    {
        return $this->db->fetchRow('SELECT id, name FROM categories WHERE id = ?', [$id]);
    }

    public function exists(int $id): bool
    {
        return $this->find($id) !== null;
    }

    public function nameTaken(string $name, ?int $exceptId = null): bool
    {
        if ($exceptId === null) {
            return $this->db->fetchRow('SELECT id FROM categories WHERE name = ?', [$name]) !== null;
        }

        return $this->db->fetchRow(
            'SELECT id FROM categories WHERE name = ? AND id <> ?',
            [$name, $exceptId]
        ) !== null;
    }

    public function create(string $name, int $userId): int
    {
        return $this->withAudit($userId, 'category.created', function () use ($name): int {
            $this->db->runQuery('INSERT INTO categories (name) VALUES (?)', [$name]);
            return (int) $this->db->lastInsertId();
        });
    }

    public function update(int $id, string $name, int $userId): void
    {
        $this->withAudit($userId, 'category.updated', function () use ($id, $name): int {
            $this->db->runQuery('UPDATE categories SET name = ? WHERE id = ?', [$name, $id]);
            return $id;
        });
    }

    public function delete(int $id, int $userId): void
    {
        $this->withAudit($userId, 'category.deleted', function () use ($id): int {
            $this->db->runQuery('DELETE FROM categories WHERE id = ?', [$id]);
            return $id;
        });
    }

    /**
     * @param callable():int $change
     */
    private function withAudit(int $userId, string $action, callable $change): int
    {
        $this->db->beginTransaction();
        try {
            $id = $change();
            $this->auditLog->record($userId, $action, 'category', $id);
            $this->db->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
