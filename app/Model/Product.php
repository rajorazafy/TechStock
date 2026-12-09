<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;
use Throwable;

class Product
{
    private const SORT_COLUMNS = [
        'name' => 'p.name COLLATE NOCASE',
        'reference' => 'p.reference COLLATE NOCASE',
        'category' => 'c.name COLLATE NOCASE',
        'price' => 'p.price',
        'stock' => 'p.stock',
        'newest' => 'p.created_at',
    ];

    /** @var SimplePdo */
    private $db;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(SimplePdo $db, AuditLog $auditLog)
    {
        $this->db = $db;
        $this->auditLog = $auditLog;
    }

    /**
     * @param array{q:string,category:string,sort:string,direction:string} $filters
     * @return array{products:array<int,mixed>,total:int,pages:int,page:int}
     */
    public function browse(array $filters, int $perPage, int $requestedPage): array
    {
        $perPage = max(1, $perPage);
        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if ($filters['q'] !== '') {
            $pattern = $this->searchPattern($filters['q']);
            $where[] = "(p.name LIKE ? ESCAPE '!' OR p.reference LIKE ? ESCAPE '!'
                OR p.brand LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!')";
            array_push($params, $pattern, $pattern, $pattern, $pattern);
        }
        if ($filters['category'] !== '') {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $filters['category'];
        }

        $whereSql = implode(' AND ', $where);
        $count = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE ' . $whereSql,
            $params
        );
        $total = (int) $count['total'];
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, $requestedPage));
        $order = self::SORT_COLUMNS[$filters['sort']] ?? self::SORT_COLUMNS['name'];
        $direction = strtoupper($filters['direction'] === 'desc' ? 'DESC' : 'ASC');
        if ($filters['sort'] === 'newest' && $filters['direction'] !== 'asc') {
            $direction = 'DESC';
        }

        $products = $this->db->fetchAll(
            'SELECT p.id, p.reference, p.brand, p.name, p.description, p.price, p.stock,
                    p.warranty_months, p.image_url, p.created_at, c.name AS category
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE ' . $whereSql . '
             ORDER BY ' . $order . ' ' . $direction . ', p.id DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [$perPage, ($page - 1) * $perPage])
        );

        return ['products' => $products, 'total' => $total, 'pages' => $pages, 'page' => $page];
    }

    /** @return array<int,mixed> */
    public function featured(int $limit): array
    {
        return $this->db->fetchAll(
            'SELECT p.id, p.reference, p.brand, p.name, p.description, p.price, p.stock,
                    p.warranty_months, p.image_url, c.name AS category
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.deleted_at IS NULL
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ?',
            [$limit]
        );
    }

    private function searchPattern(string $value): string
    {
        return '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    private function categoryExists(int $id): bool
    {
        return $this->db->fetchRow('SELECT id FROM categories WHERE id = ?', [$id]) !== null;
    }

    /**
     * @param array<string,string> $values
     * @return array<int,int|string|null>
     */
    private function dbValues(array $values): array
    {
        return [
            (int) $values['category_id'],
            $values['reference'],
            $values['brand'] === '' ? null : $values['brand'],
            $values['name'],
            $values['description'] === '' ? null : $values['description'],
            (int) $values['price'],
            (int) $values['stock'],
            (int) $values['warranty_months'],
            $values['image_url'] === '' ? null : $values['image_url'],
        ];
    }

    public function categoryIsValid(int $id): bool
    {
        return $this->categoryExists($id);
    }

    /**
     * @param array<string,string> $values
     */
    public function create(array $values, int $userId): int
    {
        return $this->withAudit($userId, 'product.created', function () use ($values): int {
            $this->db->runQuery(
                'INSERT INTO products
                    (category_id, reference, brand, name, description, price, stock,
                     warranty_months, image_url, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)',
                $this->dbValues($values)
            );
            return (int) $this->db->lastInsertId();
        });
    }

    /**
     * @param array<string,string> $values
     */
    public function update(int $id, array $values, int $userId): void
    {
        $this->withAudit($userId, 'product.updated', function () use ($id, $values): int {
            $this->db->runQuery(
                'UPDATE products
                 SET category_id = ?, reference = ?, brand = ?, name = ?, description = ?,
                     price = ?, stock = ?, warranty_months = ?, image_url = ?
                 WHERE id = ? AND deleted_at IS NULL',
                array_merge($this->dbValues($values), [$id])
            );
            return $id;
        });
    }

    public function archive(int $id, int $userId): void
    {
        $this->withAudit($userId, 'product.archived', function () use ($id): int {
            $this->db->runQuery(
                'UPDATE products SET deleted_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND deleted_at IS NULL',
                [$id]
            );
            return $id;
        });
    }

    public function find(int $id): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT p.*, c.name AS category
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL',
            [$id]
        );
    }

    /**
     * @param callable():int $change
     */
    private function withAudit(int $userId, string $action, callable $change): int
    {
        $this->db->beginTransaction();
        try {
            $id = $change();
            $this->auditLog->record($userId, $action, 'product', $id);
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
