<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Category;
use App\Utils\Config;
use flight\Engine;
use flight\Session;
use PDOException;

class CategoryController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var Category */
    private $categories;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config, Category $categories, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
        $this->categories = $categories;
        $this->session = $session;
    }

    public function index(): void
    {
        $this->app->render('categories/index', [
            'categories' => $this->categories->all(),
        ], 'body');
        $this->app->render('layout', ['title' => 'Catégories']);
    }

    public function create(): void
    {
        $this->form(null, '', []);
    }

    public function store(): void
    {
        $name = $this->readName();
        $errors = $this->validate($name);
        if ($errors !== []) {
            $this->form(null, $name, $errors);
            return;
        }

        try {
            $id = $this->categories->create($name, (int) $this->session->get('user_id'));
        } catch (PDOException $exception) {
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: categories.name') === false) {
                throw $exception;
            }
            $this->form(null, $name, ['name' => 'Cette catégorie existe déjà.']);
            return;
        }

        $this->redirectWith('success', 'Catégorie créée.', 'admin/categories/' . $id . '/edit');
    }

    public function edit(string $id): void
    {
        $category = $this->categories->find((int) $id);
        if ($category === null) {
            $this->app->notFound();
            return;
        }

        $this->form((int) $id, (string) $category['name'], []);
    }

    public function update(string $id): void
    {
        $categoryId = (int) $id;
        if (!$this->categories->exists($categoryId)) {
            $this->app->notFound();
            return;
        }

        $name = $this->readName();
        $errors = $this->validate($name, $categoryId);
        if ($errors !== []) {
            $this->form($categoryId, $name, $errors);
            return;
        }

        try {
            $this->categories->update($categoryId, $name, (int) $this->session->get('user_id'));
        } catch (PDOException $exception) {
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: categories.name') === false) {
                throw $exception;
            }
            $this->form($categoryId, $name, ['name' => 'Cette catégorie existe déjà.']);
            return;
        }

        $this->redirectWith('success', 'Catégorie modifiée.', 'admin/categories');
    }

    public function delete(string $id): void
    {
        $categoryId = (int) $id;
        if (!$this->categories->exists($categoryId)) {
            $this->app->notFound();
            return;
        }

        try {
            $this->categories->delete($categoryId, (int) $this->session->get('user_id'));
        } catch (PDOException $exception) {
            if (strpos($exception->getMessage(), 'FOREIGN KEY constraint failed') === false) {
                throw $exception;
            }
            $this->redirectWith(
                'error',
                'Cette catégorie ne peut pas être supprimée car elle est liée à des produits.',
                'admin/categories'
            );
            return;
        }

        $this->redirectWith('success', 'Catégorie supprimée.', 'admin/categories');
    }

    public function confirmDelete(string $id): void
    {
        $category = $this->categories->find((int) $id);
        if ($category === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('categories/delete', ['category' => $category], 'body');
        $this->app->render('layout', ['title' => 'Supprimer une catégorie']);
    }

    private function readName(): string
    {
        $name = $_POST['name'] ?? '';
        return is_string($name) ? trim($name) : '';
    }

    /**
     * @return array<string,string>
     */
    private function validate(string $name, ?int $exceptId = null): array
    {
        $errors = [];
        if (!preg_match('/\A.{1,80}\z/u', $name)) {
            $errors['name'] = 'Le nom est obligatoire (80 caractères maximum).';
        } elseif ($this->categories->nameTaken($name, $exceptId)) {
            $errors['name'] = 'Cette catégorie existe déjà.';
        }
        return $errors;
    }

    /**
     * @param array<string,string> $errors
     */
    private function form(?int $id, string $name, array $errors): void
    {
        $title = $id === null ? 'Nouvelle catégorie' : 'Modifier la catégorie';
        $this->app->render('categories/form', [
            'id' => $id,
            'name' => $name,
            'errors' => $errors,
        ], 'body');
        $this->app->render('layout', ['title' => $title]);
    }

    private function redirectWith(string $type, string $message, string $path): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
        $this->app->redirect($this->config->baseUrl() . $path);
    }
}
