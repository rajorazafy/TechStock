<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class AuditLog
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function record(int $userId, string $action, string $entity, int $entityId): void
    {
        $this->db->runQuery(
            'INSERT INTO audit_log (user_id, action, entity, entity_id) VALUES (?, ?, ?, ?)',
            [$userId, $action, $entity, $entityId]
        );
    }
}
