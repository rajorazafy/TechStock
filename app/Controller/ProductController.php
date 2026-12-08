<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDOException;

class ProductController
{
    private const SORT_COLUMNS = [
        'name' => 'p.name COLLATE NOCASE',
        'reference' => 'p.reference COLLATE NOCASE',
        'category' => 'c.name COLLATE NOCASE',
        'price' => 'p.price',
        'stock' => 'p.stock',
    ];

    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $filters = [
            'q' => substr($this->queryString('q'), 0, 80),
            'category' => $this->queryString('category'),
            'sort' => $this->queryString('sort'),
            'direction' => strtolower($this->queryString('direction')),
        ];
        if (!isset(self::SORT_COLUMNS[$filters['sort']])) {
            $filters['sort'] = 'name';
        }
        if (!in_array($filters['direction'], ['asc', 'desc'], true)) {
            $filters['direction'] = 'asc';
        }

        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if ($filters['q'] !== '') {
            $pattern = $this->searchPattern($filters['q']);
            $where[] = "(p.name LIKE ? ESCAPE '!' OR p.reference LIKE ? ESCAPE '!'
                OR p.brand LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!')";
            array_push($params, $pattern, $pattern, $pattern, $pattern);
        }
        $categoryId = filter_var($filters['category'], FILTER_VALIDATE_INT);
        if ($categoryId !== false && $categoryId > 0) {
            $where[] = 'p.category_id = ?';
            $params[] = $categoryId;
        } else {
            $filters['category'] = '';
        }

        $whereSql = implode(' AND ', $where);
        $count = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE ' . $whereSql,
            $params
        );
        $total = (int) $count['total'];
        $perPage = min(100, max(1, (int) $this->config->get('pagination.per_page', 10)));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = $this->pageNumber($pages);

        $products = $this->db->fetchAll(
            'SELECT p.id, p.reference, p.brand, p.name, p.price, p.stock,
                    p.warranty_months, c.name AS category
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE ' . $whereSql . '
             ORDER BY ' . self::SORT_COLUMNS[$filters['sort']] . ' '
                . strtoupper($filters['direction']) . ', p.id DESC
             LIMIT ? OFFSET ?',
            array_merge($params, [$perPage, ($page - 1) * $perPage])
        );
        $filters['page'] = $page;

        $this->render('products/index', 'Produits', [
            'products' => $products,
            'categories' => $this->categories(),
            'filters' => $filters,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function show(string $id): void
    {
        $product = $this->find((int) $id);
        if ($product === null) {
            $this->app->notFound();
            return;
        }

        $this->render('products/show', (string) $product['name'], ['product' => $product]);
    }

    public function create(): void
    {
        $this->form(null, $this->emptyValues(), []);
    }

    public function store(): void
    {
        $values = $this->readForm();
        $errors = $this->validate($values);
        if ($errors !== []) {
            $this->form(null, $values, $errors);
            return;
        }

        try {
            $this->db->runQuery(
                'INSERT INTO products
                    (category_id, reference, brand, name, price, stock, warranty_months, image_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                $this->dbValues($values)
            );
        } catch (PDOException $exception) {
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: products.reference') === false) {
                throw $exception;
            }
            $this->form(null, $values, ['reference' => 'Cette référence existe déjà.']);
            return;
        }

        $this->redirectWith('success', 'Produit créé.', 'products/' . (int) $this->db->lastInsertId());
    }

    public function edit(string $id): void
    {
        $product = $this->find((int) $id);
        if ($product === null) {
            $this->app->notFound();
            return;
        }

        $values = [];
        foreach (array_keys($this->emptyValues()) as $key) {
            $values[$key] = (string) ($product[$key] ?? '');
        }
        $this->form((int) $id, $values, []);
    }

    public function update(string $id): void
    {
        $productId = (int) $id;
        if ($this->find($productId) === null) {
            $this->app->notFound();
            return;
        }

        $values = $this->readForm();
        $errors = $this->validate($values);
        if ($errors !== []) {
            $this->form($productId, $values, $errors);
            return;
        }

        try {
            $this->db->runQuery(
                'UPDATE products
                 SET category_id = ?, reference = ?, brand = ?, name = ?, price = ?,
                     stock = ?, warranty_months = ?, image_url = ?
                 WHERE id = ? AND deleted_at IS NULL',
                array_merge($this->dbValues($values), [$productId])
            );
        } catch (PDOException $exception) {
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: products.reference') === false) {
                throw $exception;
            }
            $this->form($productId, $values, ['reference' => 'Cette référence existe déjà.']);
            return;
        }

        $this->redirectWith('success', 'Produit modifié.', 'products/' . $productId);
    }

    /**
     * @return array{category_id:string,reference:string,brand:string,name:string,price:string,stock:string,warranty_months:string,image_url:string}
     */
    private function emptyValues(): array
    {
        return [
            'category_id' => '',
            'reference' => '',
            'brand' => '',
            'name' => '',
            'price' => '',
            'stock' => '0',
            'warranty_months' => '12',
            'image_url' => '',
        ];
    }

    /**
     * @return array<string,string>
     */
    private function readForm(): array
    {
        $values = [];
        foreach (array_keys($this->emptyValues()) as $key) {
            $value = $_POST[$key] ?? '';
            $values[$key] = is_string($value) ? trim($value) : '';
        }
        return $values;
    }

    /**
     * @param array<string,string> $values
     * @return array<string,string>
     */
    private function validate(array $values): array
    {
        $errors = [];
        if (!preg_match('/\A.{1,120}\z/u', $values['name'])) {
            $errors['name'] = 'Le nom est obligatoire (120 caractères maximum).';
        }
        if (!preg_match('/\A[A-Za-z0-9._-]{1,50}\z/', $values['reference'])) {
            $errors['reference'] = 'La référence doit contenir 1 à 50 caractères (lettres, chiffres, ., _ ou -).';
        }
        if (strlen($values['brand']) > 80) {
            $errors['brand'] = 'La marque est limitée à 80 caractères.';
        }

        $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1
            || $this->db->fetchRow('SELECT id FROM categories WHERE id = ?', [$categoryId]) === null) {
            $errors['category_id'] = 'Choisissez une catégorie valide.';
        }

        $price = filter_var($values['price'], FILTER_VALIDATE_INT);
        if ($price === false || $price < 1 || $price > 2147483647) {
            $errors['price'] = 'Le prix doit être un nombre entier positif.';
        }
        $stock = filter_var($values['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0 || $stock > 2147483647) {
            $errors['stock'] = 'Le stock doit être un entier positif ou nul.';
        }
        $warranty = filter_var($values['warranty_months'], FILTER_VALIDATE_INT);
        if ($warranty === false || $warranty < 0 || $warranty > 120) {
            $errors['warranty_months'] = 'La garantie doit être comprise entre 0 et 120 mois.';
        }
        if ($values['image_url'] !== ''
            && (filter_var($values['image_url'], FILTER_VALIDATE_URL) === false
                || strtolower((string) parse_url($values['image_url'], PHP_URL_SCHEME)) !== 'https')) {
            $errors['image_url'] = 'Saisissez une URL HTTPS valide ou laissez le champ vide.';
        }

        return $errors;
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
            (int) $values['price'],
            (int) $values['stock'],
            (int) $values['warranty_months'],
            $values['image_url'] === '' ? null : $values['image_url'],
        ];
    }

    /** @return array<int,array{id:int,name:string}> */
    private function categories(): array
    {
        return $this->db->fetchAll('SELECT id, name FROM categories ORDER BY name COLLATE NOCASE');
    }

    private function find(int $id): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT p.*, c.name AS category
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL',
            [$id]
        );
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

    /**
     * @param array<string,mixed> $data
     */
    private function render(string $view, string $title, array $data): void
    {
        $this->app->render($view, $data, 'body');
        $this->app->render('layout', ['title' => $title]);
    }

    private function form(?int $id, array $values, array $errors): void
    {
        $this->render('products/form', $id === null ? 'Nouveau produit' : 'Modifier le produit', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'categories' => $this->categories(),
        ]);
    }

    private function redirectWith(string $type, string $message, string $path): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
        $this->app->redirect($this->config->baseUrl() . $path);
    }
}
