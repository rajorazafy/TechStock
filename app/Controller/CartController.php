<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class CartController
{
    private $app;

    private $config;

    private $db;

    private $session;

    public function __construct(Engine $app, Config $config, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $this->render('cart/index', 'Panier', $this->cartContents());
    }

    public function checkout(): void
    {
        $contents = $this->cartContents();
        if (!$contents['canCheckout']) {
            $this->redirectWith('error', 'Vérifiez votre panier avant de commander.', 'cart');
            return;
        }

        $customer = $this->db->fetchRow(
            'SELECT name, phone, address FROM customers
             WHERE user_id = ? AND deleted_at IS NULL',
            [(int) $this->session->get('user_id')]
        );
        if ($customer === null) {
            $this->redirectWith(
                'error',
                'Aucune fiche client n’est associée à votre compte. Contactez un administrateur.',
                'cart'
            );
            return;
        }

        $this->render('cart/checkout', 'Confirmer la commande', [
            'items' => $contents['items'],
            'total' => $contents['total'],
            'customer' => $customer,
        ]);
    }

    private function cartContents(): array
    {
        $cart = $this->cart();
        $productsById = [];
        if ($cart !== []) {
            $ids = array_keys($cart);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $products = $this->db->fetchAll(
                'SELECT id, name, price, stock
                 FROM products
                 WHERE deleted_at IS NULL AND id IN (' . $placeholders . ')',
                $ids
            );
            foreach ($products as $product) {
                $productsById[(int) $product['id']] = $product;
            }
        }

        $items = [];
        $total = 0;
        foreach ($cart as $productId => $quantity) {
            $product = $productsById[$productId] ?? null;
            $lineTotal = $product === null ? 0 : (int) $product['price'] * $quantity;
            $items[] = [
                'id' => $productId,
                'product' => $product,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ];
            $total += $lineTotal;
        }

        return [
            'items' => $items,
            'total' => $total,
            'canCheckout' => $items !== []
                && array_filter($items, static function (array $item): bool {
                    return $item['product'] === null
                        || $item['quantity'] > (int) $item['product']['stock'];
                }) === [],
        ];
    }

    public function add(): void
    {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1 || $quantity === false
            || $quantity < 1 || $quantity > 10000) {
            $this->redirectWith('error', 'Produit ou quantité invalide.', 'products');
            return;
        }

        $product = $this->db->fetchRow(
            'SELECT stock FROM products WHERE id = ? AND deleted_at IS NULL',
            [$productId]
        );
        if ($product === null) {
            $this->redirectWith('error', 'Ce produit n’est plus disponible.', 'products');
            return;
        }

        $cart = $this->cart();
        if (!isset($cart[$productId]) && count($cart) >= 50) {
            $this->redirectWith('error', 'Le panier ne peut pas contenir plus de 50 produits.', 'cart');
            return;
        }
        $newQuantity = ($cart[$productId] ?? 0) + $quantity;
        if ($newQuantity > (int) $product['stock']) {
            $this->redirectWith('error', 'La quantité dépasse le stock disponible.', 'products/' . $productId);
            return;
        }

        $cart[$productId] = $newQuantity;
        $this->session->set('cart', $cart);
        $this->redirectWith('success', 'Produit ajouté au panier.', 'cart');
    }

    public function update(): void
    {
        $submitted = $_POST['items'] ?? null;
        if (!is_array($submitted) || count($submitted) > 50) {
            $this->redirectWith('error', 'Le panier envoyé est invalide.', 'cart');
            return;
        }

        $cart = [];
        foreach ($submitted as $rawId => $rawQuantity) {
            $productId = filter_var((string) $rawId, FILTER_VALIDATE_INT);
            $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false
                || $quantity < 1 || $quantity > 10000) {
                $this->redirectWith('error', 'Chaque quantité doit être un entier positif.', 'cart');
                return;
            }

            $product = $this->db->fetchRow(
                'SELECT stock FROM products WHERE id = ? AND deleted_at IS NULL',
                [$productId]
            );
            if ($product === null || $quantity > (int) $product['stock']) {
                $this->redirectWith(
                    'error',
                    'Un produit n’est plus disponible ou la quantité dépasse le stock.',
                    'cart'
                );
                return;
            }
            $cart[$productId] = $quantity;
        }

        $this->session->set('cart', $cart);
        $this->redirectWith('success', 'Panier mis à jour.', 'cart');
    }

    public function remove(): void
    {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            $this->redirectWith('error', 'Produit invalide.', 'cart');
            return;
        }

        $cart = $this->cart();
        unset($cart[$productId]);
        $this->session->set('cart', $cart);
        $this->redirectWith('success', 'Produit retiré du panier.', 'cart');
    }

    private function cart(): array
    {
        $stored = $this->session->get('cart');
        if (!is_array($stored)) {
            return [];
        }

        $cart = [];
        foreach ($stored as $productId => $quantity) {
            $id = filter_var((string) $productId, FILTER_VALIDATE_INT);
            $count = filter_var($quantity, FILTER_VALIDATE_INT);
            if ($id !== false && $id > 0 && $count !== false && $count > 0 && $count <= 10000) {
                $cart[$id] = $count;
            }
            if (count($cart) >= 50) {
                break;
            }
        }
        if ($cart !== $stored) {
            $this->session->set('cart', $cart);
        }
        return $cart;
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
