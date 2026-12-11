<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use InvalidArgumentException;
use JsonException;

class AuditLog
{
    private const DETAIL_KEYS = ['role_from', 'role_to', 'status_from', 'status_to'];

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @param array<string,string> $details
     * @throws JsonException
     */
    public function record(
        ?int $userId,
        string $action,
        string $entity,
        ?int $entityId,
        array $details = []
    ): void
    {
        foreach ($details as $key => $value) {
            if (!in_array($key, self::DETAIL_KEYS, true)
                || !is_string($value)
                || !preg_match('/\A[a-z_]{1,30}\z/', $value)) {
                throw new InvalidArgumentException('Détail d’audit invalide ou sensible.');
            }
        }

        $this->db->runQuery(
            'INSERT INTO audit_log (user_id, action, entity, entity_id, details)
             VALUES (?, ?, ?, ?, ?)',
            [
                $userId,
                $action,
                $entity,
                $entityId,
                json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]
        );
    }

    /**
     * @param array{action:string,user_id:int,created_from:string,created_before:string} $filters
     * @return array{entries:array<int,mixed>,total:int,pages:int,page:int}
     */
    public function browse(array $filters, int $perPage, int $requestedPage): array
    {
        $where = [];
        $params = [];
        if ($filters['action'] !== '') {
            $where[] = 'l.action = ?';
            $params[] = $filters['action'];
        }
        if ($filters['user_id'] > 0) {
            $where[] = 'l.user_id = ?';
            $params[] = $filters['user_id'];
        }
        if ($filters['created_from'] !== '') {
            $where[] = 'l.created_at >= ?';
            $params[] = $filters['created_from'];
        }
        if ($filters['created_before'] !== '') {
            $where[] = 'l.created_at < ?';
            $params[] = $filters['created_before'];
        }
        $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $count = $this->db->fetchRow('SELECT COUNT(*) AS total FROM audit_log l' . $whereSql, $params);
        $total = (int) $count['total'];
        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = min($pages, max(1, $requestedPage));
        $entries = $this->db->fetchAll(
            'SELECT l.id, l.user_id, u.name AS actor_name, l.action, l.entity, l.entity_id,
                    l.details, l.created_at
             FROM audit_log l
             LEFT JOIN users u ON u.id = l.user_id' . $whereSql . '
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [max(1, $perPage), ($page - 1) * max(1, $perPage)])
        );

        return ['entries' => $entries, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** @return array{actions:array<int,mixed>,users:array<int,mixed>} */
    public function filterOptions(): array
    {
        return [
            'actions' => $this->db->fetchAll('SELECT DISTINCT action FROM audit_log ORDER BY action'),
            'users' => $this->db->fetchAll(
                'SELECT DISTINCT u.id, u.name
                 FROM users u JOIN audit_log l ON l.user_id = u.id
                 ORDER BY u.name COLLATE NOCASE'
            ),
        ];
    }

    public function find(int $id)
    {
        return $this->db->fetchRow(
            'SELECT l.id, l.user_id, u.name AS actor_name, l.action, l.entity, l.entity_id,
                    l.details, l.created_at
             FROM audit_log l LEFT JOIN users u ON u.id = l.user_id
             WHERE l.id = ?',
            [$id]
        );
    }
}
