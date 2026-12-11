<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;
use Throwable;

/**
 * Clients : liste, détail, création, modification, suppression logique.
 * Les droits sont vérifiés par les routes (app/config/routes.php).
 */
class CustomerController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var AuditLog */
    private $auditLog;

    /**
     * @param Engine<object> $app
     */
    public function __construct(
        Engine $app,
        Config $config,
        SimplePdo $db,
        Session $session,
        AuditLog $auditLog
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
        $this->auditLog = $auditLog;
    }

    /** Liste paginée côté serveur. */
    public function index(): void
    {
        $perPage = max(1, (int) $this->config->get('pagination.per_page', 10));
        $row = $this->db->fetchRow('SELECT COUNT(*) AS total FROM customers WHERE deleted_at IS NULL');
        $total = (int) $row['total'];
        $pages = max(1, (int) ceil($total / $perPage));

        // La page demandée reste toujours entre 1 et la dernière page
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($pages, max(1, (int) $page));

        $customers = $this->db->fetchAll(
            'SELECT id, name, phone, address FROM customers
             WHERE deleted_at IS NULL
             ORDER BY name, id
             LIMIT ? OFFSET ?',
            [$perPage, ($page - 1) * $perPage]
        );

        $this->render('customers/index', 'Clients', [
            'customers' => $customers,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function show(string $id): void
    {
        $customer = $this->find((int) $id);
        if ($customer === null) {
            $this->app->notFound();
            return;
        }

        $this->render('customers/show', 'Client', ['customer' => $customer]);
    }

    public function create(): void
    {
        $this->form(null, ['name' => '', 'phone' => '', 'address' => ''], []);
    }

    public function store(): void
    {
        $values = $this->readForm();
        $errors = $this->validate($values, 0);
        if ($errors !== []) {
            $this->form(null, $values, $errors);
            return;
        }

        try {
            $this->db->runQuery(
                'INSERT INTO customers (name, phone, address) VALUES (?, ?, ?)',
                [$values['name'], $values['phone'], $values['address']]
            );
        } catch (PDOException $exception) {
            $this->handleDuplicatePhone($exception, null, $values);
            return;
        }

        $this->redirectWith('success', 'Client créé.', 'customers/' . (int) $this->db->lastInsertId());
    }

    public function edit(string $id): void
    {
        $customer = $this->find((int) $id);
        if ($customer === null) {
            $this->app->notFound();
            return;
        }

        $this->form((int) $id, [
            'name' => (string) $customer['name'],
            'phone' => (string) $customer['phone'],
            'address' => (string) $customer['address'],
        ], []);
    }

    public function update(string $id): void
    {
        $customerId = (int) $id;
        if ($this->find($customerId) === null) {
            $this->app->notFound();
            return;
        }

        $values = $this->readForm();
        $errors = $this->validate($values, $customerId);
        if ($errors !== []) {
            $this->form($customerId, $values, $errors);
            return;
        }

        try {
            $this->db->runQuery(
                'UPDATE customers SET name = ?, phone = ?, address = ? WHERE id = ?',
                [$values['name'], $values['phone'], $values['address'], $customerId]
            );
        } catch (PDOException $exception) {
            $this->handleDuplicatePhone($exception, $customerId, $values);
            return;
        }

        $this->redirectWith('success', 'Client modifié.', 'customers/' . $customerId);
    }

    /** Page de confirmation avant suppression. */
    public function confirmDelete(string $id): void
    {
        $customer = $this->find((int) $id);
        if ($customer === null) {
            $this->app->notFound();
            return;
        }

        $this->render('customers/delete', 'Supprimer un client', ['customer' => $customer]);
    }

    /** Suppression logique : la ligne reste, deleted_at est rempli. */
    public function delete(string $id): void
    {
        $customerId = (int) $id;
        if ($this->find($customerId) === null) {
            $this->app->notFound();
            return;
        }

        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'UPDATE customers SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?',
                [$customerId]
            );
            $this->auditLog->record(
                (int) $this->session->get('user_id'),
                'customer.archived',
                'customer',
                $customerId
            );
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            // Message levé par le trigger customer_soft_delete
            if (strpos($exception->getMessage(), 'commande en cours') === false) {
                throw $exception;
            }
            $this->redirectWith(
                'error',
                'Suppression impossible : ce client a une commande en cours.',
                'customers/' . $customerId
            );
            return;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->redirectWith('success', 'Client supprimé.', 'customers');
    }

    /** @return mixed la ligne du client, ou null s'il n'existe pas ou est supprimé */
    private function find(int $id)
    {
        return $this->db->fetchRow(
            'SELECT id, name, phone, address, created_at FROM customers
             WHERE id = ? AND deleted_at IS NULL',
            [$id]
        );
    }

    /** @return array{name:string,phone:string,address:string} */
    private function readForm(): array
    {
        $read = static function (string $key): string {
            $value = $_POST[$key] ?? '';
            return is_string($value) ? trim($value) : '';
        };

        return [
            'name' => $read('name'),
            'phone' => str_replace(' ', '', $read('phone')),
            'address' => $read('address'),
        ];
    }

    /**
     * @param array<string,string> $values
     * @return array<string,string> champ => message d'erreur
     */
    private function validate(array $values, int $currentId): array
    {
        $errors = [];

        // /u : on compte des caractères (accents compris), pas des octets
        if (!preg_match('/\A.{1,100}\z/u', $values['name'])) {
            $errors['name'] = 'Le nom est obligatoire (100 caractères maximum).';
        }

        if (!preg_match('/\A\+?[0-9]{7,15}\z/', $values['phone'])) {
            $errors['phone'] = 'Le téléphone doit contenir de 7 à 15 chiffres.';
        } elseif ($this->db->fetchRow(
            'SELECT id FROM customers WHERE phone = ? AND id <> ? AND deleted_at IS NULL',
            [$values['phone'], $currentId]
        ) !== null) {
            $errors['phone'] = 'Ce téléphone appartient déjà à un autre client.';
        }

        if (!preg_match('/\A.{0,200}\z/su', $values['address'])) {
            $errors['address'] = 'L\'adresse est limitée à 200 caractères.';
        }

        return $errors;
    }

    /**
     * Cas rare : le même téléphone a été enregistré entre la vérification et l'écriture.
     *
     * @param array<string,string> $values
     */
    private function handleDuplicatePhone(PDOException $exception, ?int $id, array $values): void
    {
        if (strpos($exception->getMessage(), 'UNIQUE constraint failed: customers.phone') === false) {
            throw $exception;
        }

        $this->form($id, $values, ['phone' => 'Ce téléphone appartient déjà à un autre client.']);
    }

    /**
     * Même formulaire pour la création ($id = null) et la modification.
     *
     * @param array<string,string> $values
     * @param array<string,string> $errors
     */
    private function form(?int $id, array $values, array $errors): void
    {
        $title = $id === null ? 'Nouveau client' : 'Modifier le client';
        $this->render('customers/form', $title, [
            'id' => $id,
            'heading' => $title,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    /**
     * @param array<string,mixed> $data
     */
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
