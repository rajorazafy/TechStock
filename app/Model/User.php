<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class User
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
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

    public function setActive(int $id, int $active): void
    {
        $this->db->runQuery(
            'UPDATE users SET is_active = ?, token_version = token_version + 1 WHERE id = ?',
            [$active, $id]
        );
    }

    public function setRole(int $id, string $role): void
    {
        $this->db->runQuery(
            'UPDATE users SET role = ?, token_version = token_version + 1 WHERE id = ?',
            [$role, $id]
        );
    }
}
