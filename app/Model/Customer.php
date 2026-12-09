<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;
use RuntimeException;

class Customer
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function createForUser(int $userId, string $name, string $phone): int
    {
        $this->db->runQuery(
            'INSERT INTO customers (user_id, name, phone) VALUES (?, ?, ?)',
            [$userId, $name, $phone]
        );
        return (int) $this->db->lastInsertId();
    }

    public function findActiveByUserId(int $userId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT id, user_id, name, phone, address
             FROM customers
             WHERE user_id = ? AND deleted_at IS NULL',
            [$userId]
        );
    }

    public function linkToUser(int $customerId, int $userId): void
    {
        $statement = $this->db->runQuery(
            'UPDATE customers
             SET user_id = ?
             WHERE id = ? AND user_id IS NULL AND deleted_at IS NULL',
            [$userId, $customerId]
        );
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('La fiche client a déjà été associée ou n’est plus disponible.');
        }
    }
}
