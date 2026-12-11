<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use RuntimeException;
use Throwable;

class User
{
    /** @var SimplePdo */
    private $db;

    private $auditLog;

    public function __construct(SimplePdo $db, AuditLog $auditLog)
    {
        $this->db = $db;
        $this->auditLog = $auditLog;
    }

    /** @return array<int,array{id:int,name:string,email:string,role:string,is_active:int}> */
    public function all(): array
    {
        return $this->db->fetchAll('SELECT id, name, email, role, is_active FROM users ORDER BY name');
    }

    public function exists(int $id): bool
    {
        return $this->db->fetchRow('SELECT id FROM users WHERE id = ?', [$id]) !== null;
    }

    public function setActive(int $id, int $active, int $actorId): void
    {
        if (!in_array($active, [0, 1], true)) {
            throw new RuntimeException('État de compte invalide.');
        }

        $this->db->beginTransaction();
        try {
            if ($active === 0) {
                $this->preserveActiveAdministrator($id);
            }
            $this->db->runQuery(
                'UPDATE users SET is_active = ?, token_version = token_version + 1 WHERE id = ?',
                [$active, $id]
            );
            $this->auditLog->record(
                $actorId,
                $active === 1 ? 'user.activated' : 'user.deactivated',
                'user',
                $id
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function setRole(int $id, string $role, int $actorId): void
    {
        $this->db->beginTransaction();
        try {
            $current = $this->db->fetchRow('SELECT role FROM users WHERE id = ?', [$id]);
            if ($current === null) {
                throw new RuntimeException('Compte introuvable.');
            }
            if ($role !== 'admin') {
                $this->preserveActiveAdministrator($id);
            }
            $this->db->runQuery(
                'UPDATE users SET role = ?, token_version = token_version + 1 WHERE id = ?',
                [$role, $id]
            );
            $this->auditLog->record(
                $actorId,
                'user.role_changed',
                'user',
                $id,
                ['role_from' => (string) $current['role'], 'role_to' => $role]
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function preserveActiveAdministrator(int $id): void
    {
        $target = $this->db->fetchRow(
            'SELECT id FROM users WHERE id = ? AND role = \'admin\' AND is_active = 1',
            [$id]
        );
        if ($target === null) {
            return;
        }

        $count = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM users WHERE role = \'admin\' AND is_active = 1'
        );
        if ((int) $count['total'] <= 1) {
            throw new RuntimeException('Au moins un compte administrateur actif doit être conservé.');
        }
    }
}
