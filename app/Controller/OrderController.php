<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Customer;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDOException;
use Throwable;

class OrderController
{
    private const STATUSES = ['pending', 'paid', 'cancelled'];
    private const SORT_COLUMNS = [
        'id' => 'o.id',
        'created_at' => 'o.created_at',
        'customer' => 'c.name COLLATE NOCASE',
        'creator' => 'u.name COLLATE NOCASE',
        'lines' => 'COUNT(ol.id)',
        'status' => 'o.status',
        'total' => 'COALESCE(SUM(ol.quantity * ol.unit_price), 0)',
    ];

    private $app;

    private $config;

    private $db;

    private $customers;

    private $auditLog;

    private $session;

    public function __construct(
        Engine $app,
        Config $config,
        SimplePdo $db,
        Customer $customers,
        AuditLog $auditLog,
        Session $session
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->customers = $customers;
        $this->auditLog = $auditLog;
        $this->session = $session;
    }

    public function index(): void
    {
        $filters = [
            'q' => substr($this->queryString('q'), 0, 80),
            'status' => $this->queryString('status'),
            'date_from' => $this->queryString('date_from'),
            'date_to' => $this->queryString('date_to'),
            'sort' => $this->queryString('sort'),
            'direction' => strtolower($this->queryString('direction')),
        ];
        if (!isset(self::SORT_COLUMNS[$filters['sort']])) {
            $filters['sort'] = 'created_at';
        }
        if (!in_array($filters['direction'], ['asc', 'desc'], true)) {
            $filters['direction'] = 'desc';
        }

        $where = [];
        $params = [];
        if (!$this->canManageAll()) {
            $where[] = 'o.user_id = ?';
            $params[] = (int) $this->session->get('user_id');
        }
        if (in_array($filters['status'], self::STATUSES, true)) {
            $where[] = 'o.status = ?';
            $params[] = $filters['status'];
        } else {
            $filters['status'] = '';
        }
        $filterErrors = [];
        foreach (['date_from', 'date_to'] as $dateField) {
            if ($filters[$dateField] !== '' && !$this->isDate($filters[$dateField])) {
                $filterErrors[$dateField] = 'Saisissez une date valide.';
                $filters[$dateField] = '';
            }
        }
        if ($filters['date_from'] !== '') {
            $where[] = 'o.created_at >= ?';
            $params[] = $this->utcDateBoundary($filters['date_from'], false);
        }
        if ($filters['date_to'] !== '') {
            $where[] = 'o.created_at <= ?';
            $params[] = $this->utcDateBoundary($filters['date_to'], true);
        }
        if ($filters['q'] !== '') {
            $pattern = $this->searchPattern($filters['q']);
            $where[] = "(CAST(o.id AS TEXT) LIKE ? ESCAPE '!'
                OR c.name LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!'
                OR EXISTS (
                    SELECT 1 FROM order_lines sx
                    JOIN products sp ON sp.id = sx.product_id
                    WHERE sx.order_id = o.id
                      AND (sp.name LIKE ? ESCAPE '!' OR sp.reference LIKE ? ESCAPE '!')
                ))";
            array_push($params, $pattern, $pattern, $pattern, $pattern, $pattern);
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $count = $this->db->fetchRow(
            'SELECT COUNT(*) AS total
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             ' . $whereSql,
            $params
        );
        $total = (int) $count['total'];
        $perPage = min(100, max(1, (int) $this->config->get('pagination.per_page', 10)));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = $this->pageNumber($pages);

        $orders = $this->db->fetchAll(
            'SELECT o.id, o.created_at, o.status, c.name AS customer, u.name AS creator,
                    COUNT(ol.id) AS line_count,
                    COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS total_amount
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             ' . $whereSql . '
             GROUP BY o.id
             ORDER BY ' . self::SORT_COLUMNS[$filters['sort']] . ' '
                . strtoupper($filters['direction']) . ', o.id DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [$perPage, ($page - 1) * $perPage])
        );
        $filters['page'] = $page;

        $this->render('orders/index', 'Commandes', [
            'orders' => $orders,
            'filters' => $filters,
            'filterErrors' => $filterErrors,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'canManageAll' => $this->canManageAll(),
        ]);
    }

    public function create(): void
    {
        if (!$this->canManageAll()) {
            $this->app->redirect($this->config->baseUrl() . 'cart');
            return;
        }

        $this->form(null, [
            'customer_id' => '',
            'lines' => [['product_id' => '', 'quantity' => '1']],
        ], []);
    }

    public function store(): void
    {
        if (!$this->canManageAll()) {
            $this->storeCartOrder();
            return;
        }

        $values = $this->readForm();
        if ($this->hasMalformedLines()) {
            $this->form(null, $values, ['lines' => 'Le formulaire contient des lignes invalides.']);
            return;
        }
        $errors = [];
        $customerId = $this->resolveCustomerId($values, $errors);
        if ($errors !== []) {
            $this->form(null, $values, $errors);
            return;
        }

        $this->db->beginTransaction();
        try {
            [$lines, $lineErrors] = $this->prepareLines($values['lines']);
            if ($lineErrors !== []) {
                $this->db->rollBack();
                $this->form(null, $values, $lineErrors);
                return;
            }

            $this->db->runQuery(
                'INSERT INTO orders (customer_id, user_id, status) VALUES (?, ?, ?)',
                [$customerId, (int) $this->session->get('user_id'), 'pending']
            );
            $orderId = (int) $this->db->lastInsertId();
            $this->insertLines($orderId, $lines);
            $this->auditLog->record(
                (int) $this->session->get('user_id'),
                'order.created',
                'order',
                $orderId
            );
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (strpos($exception->getMessage(), 'CHECK constraint failed: stock >= 0') !== false) {
                $this->form(null, $values, ['lines' => 'Le stock disponible a changé. Vérifiez les quantités.']);
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->redirectWith('success', 'Commande créée et stock réservé.', 'orders/' . $orderId);
    }

    private function storeCartOrder(): void
    {
        $cart = $this->session->get('cart');
        if (!is_array($cart) || $cart === [] || count($cart) > 50) {
            $this->redirectWith('error', 'Votre panier est vide ou invalide.', 'cart');
            return;
        }

        $customer = $this->customers->findActiveByUserId((int) $this->session->get('user_id'));
        if ($customer === null) {
            $this->redirectWith(
                'error',
                'Aucune fiche client n’est associée à votre compte. Contactez un administrateur.',
                'cart'
            );
            return;
        }

        $inputLines = [];
        foreach ($cart as $productId => $quantity) {
            $inputLines[] = [
                'product_id' => is_int($productId) || is_string($productId) ? (string) $productId : '',
                'quantity' => is_int($quantity) || is_string($quantity) ? (string) $quantity : '',
            ];
        }

        $this->db->beginTransaction();
        try {
            [$lines, $errors] = $this->prepareLines($inputLines);
            if ($errors !== []) {
                $this->db->rollBack();
                $this->redirectWith('error', reset($errors), 'cart');
                return;
            }

            $userId = (int) $this->session->get('user_id');
            $this->db->runQuery(
                'INSERT INTO orders (customer_id, user_id, status) VALUES (?, ?, ?)',
                [(int) $customer['id'], $userId, 'pending']
            );
            $orderId = (int) $this->db->lastInsertId();
            $this->insertLines($orderId, $lines);
            $this->auditLog->record($userId, 'order.created', 'order', $orderId);
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (strpos($exception->getMessage(), 'CHECK constraint failed: stock >= 0') !== false) {
                $this->redirectWith('error', 'Le stock vient de changer. Vérifiez votre panier.', 'cart');
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->session->delete('cart');
        $this->redirectWith('success', 'Commande enregistrée. Le stock est réservé.', 'orders/' . $orderId);
    }

    public function show(string $id): void
    {
        $order = $this->findAccessible((int) $id);
        if ($order === null) {
            $this->app->notFound();
            return;
        }
        $lines = $this->db->fetchAll(
            'SELECT ol.product_id, p.reference, p.name, ol.quantity, ol.unit_price,
                    ol.quantity * ol.unit_price AS line_total
             FROM order_lines ol JOIN products p ON p.id = ol.product_id
             WHERE ol.order_id = ? ORDER BY p.name COLLATE NOCASE',
            [(int) $id]
        );
        $total = 0;
        foreach ($lines as $line) {
            $total += (int) $line['line_total'];
        }

        $this->render('orders/show', 'Commande #' . (int) $id, [
            'order' => $order,
            'lines' => $lines,
            'totalAmount' => $total,
            'canManageAll' => $this->canManageAll(),
            'isOwner' => (int) $order['user_id'] === (int) $this->session->get('user_id'),
        ]);
    }

    public function edit(string $id): void
    {
        $order = $this->findAccessible((int) $id);
        if ($order === null) {
            $this->app->notFound();
            return;
        }
        if ((int) $order['user_id'] !== (int) $this->session->get('user_id')
            || $order['status'] !== 'pending') {
            $this->forbidden();
            return;
        }

        $lines = $this->db->fetchAll(
            'SELECT product_id, quantity FROM order_lines WHERE order_id = ? ORDER BY id',
            [(int) $id]
        );
        $this->form((int) $id, [
            'customer_id' => (string) $order['customer_id'],
            'lines' => array_map(static function (Collection $line): array {
                return [
                    'product_id' => (string) $line['product_id'],
                    'quantity' => (string) $line['quantity'],
                ];
            }, $lines),
        ], []);
    }

    public function update(string $id): void
    {
        $orderId = (int) $id;
        $order = $this->findAccessible($orderId);
        if ($order === null) {
            $this->app->notFound();
            return;
        }
        if ((int) $order['user_id'] !== (int) $this->session->get('user_id')
            || $order['status'] !== 'pending') {
            $this->forbidden();
            return;
        }

        $values = $this->readForm();
        if ($this->hasMalformedLines()) {
            $this->form($orderId, $values, ['lines' => 'Le formulaire contient des lignes invalides.']);
            return;
        }
        $errors = [];
        $customerId = $this->resolveCustomerId($values, $errors);
        if ($errors !== []) {
            $this->form($orderId, $values, $errors);
            return;
        }

        $this->db->beginTransaction();
        try {
            [$lines, $lineErrors] = $this->prepareLines($values['lines'], $orderId);
            if ($lineErrors !== []) {
                $this->db->rollBack();
                $this->form($orderId, $values, $lineErrors);
                return;
            }
            $update = $this->db->runQuery(
                "UPDATE orders SET customer_id = ? WHERE id = ? AND user_id = ? AND status = 'pending'",
                [$customerId, $orderId, (int) $this->session->get('user_id')]
            );
            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                $this->forbidden();
                return;
            }
            $this->db->runQuery('DELETE FROM order_lines WHERE order_id = ?', [$orderId]);
            $this->insertLines($orderId, $lines);
            $this->auditLog->record(
                (int) $this->session->get('user_id'),
                'order.updated',
                'order',
                $orderId
            );
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (strpos($exception->getMessage(), 'CHECK constraint failed: stock >= 0') !== false) {
                $this->form($orderId, $values, ['lines' => 'Le stock disponible a changé. Vérifiez les quantités.']);
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->redirectWith('success', 'Commande modifiée.', 'orders/' . $orderId);
    }

    public function changeStatus(string $id): void
    {
        $orderId = (int) $id;
        $order = $this->findAccessible($orderId);
        if ($order === null) {
            $this->app->notFound();
            return;
        }

        $newStatus = $_POST['status'] ?? '';
        if (!is_string($newStatus) || !in_array($newStatus, self::STATUSES, true)) {
            $this->redirectWith('error', 'Statut de commande invalide.', 'orders/' . $orderId);
            return;
        }

        $transitions = [
            'pending' => ['paid', 'cancelled'],
            'paid' => ['cancelled'],
            'cancelled' => [],
        ];
        if (!in_array($newStatus, $transitions[$order['status']] ?? [], true)) {
            $this->redirectWith('error', 'Cette transition de statut est interdite.', 'orders/' . $orderId);
            return;
        }

        $isOwner = (int) $order['user_id'] === (int) $this->session->get('user_id');
        $ownerAction = $isOwner && $order['status'] === 'pending'
            && $newStatus === 'cancelled';
        $managerAction = $this->canManageAll()
            && in_array($newStatus, ['paid', 'cancelled'], true);
        if (!$ownerAction && !$managerAction) {
            $this->forbidden();
            return;
        }

        if ($newStatus === 'paid') {
            $lineCount = $this->db->fetchRow(
                'SELECT COUNT(*) AS total FROM order_lines WHERE order_id = ?',
                [$orderId]
            );
            if ((int) $lineCount['total'] === 0) {
                $this->redirectWith('error', 'Une commande vide ne peut pas être payée.', 'orders/' . $orderId);
                return;
            }
        }

        $this->db->beginTransaction();
        try {
            $this->db->runQuery('UPDATE orders SET status = ? WHERE id = ?', [$newStatus, $orderId]);
            $this->auditLog->record(
                (int) $this->session->get('user_id'),
                'order.status_changed',
                'order',
                $orderId,
                ['status_from' => (string) $order['status'], 'status_to' => $newStatus]
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->redirectWith('success', 'Statut de commande mis à jour.', 'orders/' . $orderId);
    }

    private function readForm(): array
    {
        $customer = $_POST['customer_id'] ?? '';
        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $customerId = is_string($customer) ? trim($customer) : '';
        $lines = [];
        if (is_array($productIds) && is_array($quantities)) {
            $count = min(count($productIds), count($quantities), 50);
            for ($index = 0; $index < $count; $index++) {
                $productId = $productIds[$index] ?? '';
                $quantity = $quantities[$index] ?? '';
                $lines[] = [
                    'product_id' => is_string($productId) ? trim($productId) : '',
                    'quantity' => is_string($quantity) ? trim($quantity) : '',
                ];
            }
        }

        return ['customer_id' => $customerId, 'lines' => $lines];
    }

    private function hasMalformedLines(): bool
    {
        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        return !is_array($productIds)
            || !is_array($quantities)
            || count($productIds) !== count($quantities)
            || count($productIds) > 50;
    }

    private function validateCustomer(string $customerId): array
    {
        $id = filter_var($customerId, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1
            || $this->db->fetchRow(
                'SELECT id FROM customers WHERE id = ? AND deleted_at IS NULL',
                [$id]
            ) === null) {
            return ['customer_id' => 'Choisissez un client actif.'];
        }
        return [];
    }

    /**
     * Users always use their linked customer record; staff may select an active customer.
     *
     * @param array<string,mixed> $values
     * @param array<string,string> $errors
     */
    private function resolveCustomerId(array &$values, array &$errors): ?int
    {
        if ($this->canManageAll()) {
            $errors = $this->validateCustomer((string) $values['customer_id']);
            if ($errors !== []) {
                return null;
            }
            return (int) $values['customer_id'];
        }

        $customer = $this->customers->findActiveByUserId((int) $this->session->get('user_id'));
        if ($customer === null) {
            $errors['customer_id'] = 'Votre compte n’est associé à aucune fiche client. Contactez un administrateur.';
            return null;
        }

        $customerId = (int) $customer['id'];
        $values['customer_id'] = (string) $customerId;
        return $customerId;
    }

    private function prepareLines(array $inputLines, ?int $orderId = null): array
    {
        $lines = [];
        $errors = [];
        $seen = [];
        foreach ($inputLines as $input) {
            if ($input['product_id'] === '' && $input['quantity'] === '') {
                continue;
            }
            $productId = filter_var($input['product_id'], FILTER_VALIDATE_INT);
            $quantity = filter_var($input['quantity'], FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false
                || $quantity < 1 || $quantity > 10000) {
                $errors['lines'] = 'Chaque ligne doit avoir un produit et une quantité entière positive.';
                continue;
            }
            if (isset($seen[$productId])) {
                $errors['lines'] = 'Un produit ne peut apparaître qu’une seule fois dans la commande.';
                continue;
            }
            $seen[$productId] = true;
            $product = $this->db->fetchRow(
                'SELECT p.id, p.price, p.stock, COALESCE(ol.quantity, 0) AS reserved
                 FROM products p
                 LEFT JOIN order_lines ol ON ol.product_id = p.id AND ol.order_id = ?
                 WHERE p.id = ? AND p.deleted_at IS NULL',
                [$orderId, $productId]
            );
            if ($product === null) {
                $errors['lines'] = 'Un produit sélectionné n’est plus disponible.';
                continue;
            }
            if ($quantity > (int) $product['stock'] + (int) $product['reserved']) {
                $errors['lines'] = 'La quantité demandée dépasse le stock disponible.';
                continue;
            }
            $lines[] = [
                'product_id' => (int) $product['id'],
                'quantity' => $quantity,
                'unit_price' => (int) $product['price'],
            ];
        }
        if ($lines === [] && $errors === []) {
            $errors['lines'] = 'Ajoutez au moins un produit à la commande.';
        }
        return [$lines, $errors];
    }

    private function insertLines(int $orderId, array $lines): void
    {
        foreach ($lines as $line) {
            $this->db->runQuery(
                'INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
                 VALUES (?, ?, ?, ?)',
                [$orderId, $line['product_id'], $line['quantity'], $line['unit_price']]
            );
        }
    }

    private function findAccessible(int $id): ?Collection
    {
        $params = [$id];
        $ownerSql = '';
        if (!$this->canManageAll()) {
            $ownerSql = ' AND o.user_id = ?';
            $params[] = (int) $this->session->get('user_id');
        }
        return $this->db->fetchRow(
            'SELECT o.*, c.name AS customer, u.name AS creator
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             JOIN users u ON u.id = o.user_id
             WHERE o.id = ?' . $ownerSql,
            $params
        );
    }

    private function canManageAll(): bool
    {
        return in_array($this->session->get('role'), ['manager', 'admin'], true);
    }

    private function forbidden(): void
    {
        $this->app->response()->status(403);
        $this->app->response()->write('Accès interdit.');
    }

    private function form(?int $id, array $values, array $errors): void
    {
        $canManageAll = $this->canManageAll();
        $linkedCustomer = $canManageAll
            ? null
            : $this->customers->findActiveByUserId((int) $this->session->get('user_id'));
        $this->render('orders/form', $id === null ? 'Nouvelle commande' : 'Modifier la commande', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'canManageAll' => $canManageAll,
            'linkedCustomer' => $linkedCustomer,
            'customers' => $canManageAll ? $this->db->fetchAll(
                'SELECT id, name FROM customers WHERE deleted_at IS NULL ORDER BY name COLLATE NOCASE'
            ) : [],
            'products' => $this->db->fetchAll(
                'SELECT id, reference, name, price, stock FROM products
                 WHERE deleted_at IS NULL ORDER BY name COLLATE NOCASE'
            ),
        ]);
    }

    private function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function utcDateBoundary(string $date, bool $endOfDay): string
    {
        $time = $endOfDay ? '23:59:59' : '00:00:00';
        $local = new \DateTimeImmutable($date . ' ' . $time, new \DateTimeZone(date_default_timezone_get()));
        return $local->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function pageNumber(int $pages): int
    {
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        return min($pages, max(1, $page === false ? 1 : $page));
    }

    private function queryString(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private function searchPattern(string $value): string
    {
        return '%' . strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    private function render(string $view, string $title, array $data): void
    {
        $this->app->render($view, $data, 'body');
        $this->app->render('layout', ['title' => $title]);
    }

    private function redirectWith(string $type, string $message, string $path): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
        $this->app->redirect($this->config->baseUrl() . $path);
    }
}
