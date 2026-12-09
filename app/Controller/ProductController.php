<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Category;
use App\Model\Product;
use App\Utils\Config;
use flight\Engine;
use flight\Session;
use PDOException;

class ProductController
{
    private const SORTS = ['name', 'reference', 'category', 'price', 'stock', 'newest'];

    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var Product */
    private $products;

    /** @var Category */
    private $categories;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(
        Engine $app,
        Config $config,
        Product $products,
        Category $categories,
        Session $session
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->products = $products;
        $this->categories = $categories;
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
        if (!in_array($filters['sort'], self::SORTS, true)) {
            $filters['sort'] = 'name';
        }
        if (!in_array($filters['direction'], ['asc', 'desc'], true)) {
            $filters['direction'] = $filters['sort'] === 'newest' ? 'desc' : 'asc';
        }
        $categoryId = filter_var($filters['category'], FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1) {
            $filters['category'] = '';
        }

        $perPage = min(100, max(1, (int) $this->config->get('pagination.per_page', 10)));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $result = $this->products->browse(
            $filters,
            $perPage,
            $requestedPage === false ? 1 : max(1, $requestedPage)
        );
        $filters['page'] = $result['page'];

        $this->render('products/index', 'Produits', [
            'products' => $result['products'],
            'categories' => $this->categories->options(),
            'filters' => $filters,
            'page' => $result['page'],
            'pages' => $result['pages'],
            'total' => $result['total'],
        ]);
    }

    public function show(string $id): void
    {
        $product = $this->products->find((int) $id);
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
            $id = $this->products->create($values, (int) $this->session->get('user_id'));
        } catch (PDOException $exception) {
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: products.reference') === false) {
                throw $exception;
            }
            $this->form(null, $values, ['reference' => 'Cette référence existe déjà.']);
            return;
        }

        $this->redirectWith('success', 'Produit créé.', 'products/' . $id);
    }

    public function edit(string $id): void
    {
        $product = $this->products->find((int) $id);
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
        if ($this->products->find($productId) === null) {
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
            $this->products->update($productId, $values, (int) $this->session->get('user_id'));
        } catch (PDOException $exception) {
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: products.reference') === false) {
                throw $exception;
            }
            $this->form($productId, $values, ['reference' => 'Cette référence existe déjà.']);
            return;
        }

        $this->redirectWith('success', 'Produit modifié.', 'products/' . $productId);
    }

    public function archive(string $id): void
    {
        $productId = (int) $id;
        if ($this->products->find($productId) === null) {
            $this->app->notFound();
            return;
        }

        $this->products->archive($productId, (int) $this->session->get('user_id'));
        $this->redirectWith('success', 'Produit archivé.', 'products');
    }

    /**
     * @return array{category_id:string,reference:string,brand:string,name:string,description:string,price:string,stock:string,warranty_months:string,image_url:string}
     */
    private function emptyValues(): array
    {
        return [
            'category_id' => '',
            'reference' => '',
            'brand' => '',
            'name' => '',
            'description' => '',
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
        if (!preg_match('/\A.{0,2000}\z/su', $values['description'])) {
            $errors['description'] = 'La description est limitée à 2 000 caractères.';
        }

        $categoryId = filter_var($values['category_id'], FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1 || !$this->products->categoryIsValid($categoryId)) {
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
        if ($values['image_url'] !== '') {
            $scheme = strtolower((string) parse_url($values['image_url'], PHP_URL_SCHEME));
            if (filter_var($values['image_url'], FILTER_VALIDATE_URL) === false
                || !in_array($scheme, ['http', 'https'], true)) {
                $errors['image_url'] = 'Saisissez une URL HTTP ou HTTPS valide, ou laissez le champ vide.';
            }
        }

        return $errors;
    }

    private function queryString(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param array<string,mixed> $data
     */
    private function render(string $view, string $title, array $data): void
    {
        $this->app->render($view, $data, 'body');
        $this->app->render('layout', ['title' => $title]);
    }

    /**
     * @param array<string,string> $values
     * @param array<string,string> $errors
     */
    private function form(?int $id, array $values, array $errors): void
    {
        $title = $id === null ? 'Nouveau produit' : 'Modifier le produit';
        $this->render('products/form', $title, [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'categories' => $this->categories->options(),
        ]);
    }

    private function redirectWith(string $type, string $message, string $path): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
        $this->app->redirect($this->config->baseUrl() . $path);
    }
}
