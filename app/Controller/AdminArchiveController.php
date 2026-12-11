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

class AdminArchiveController
{
    private $app;

    private $config;

    private $db;

    private $auditLog;

    private $session;

    public function __construct(
        Engine $app,
        Config $config,
        SimplePdo $db,
        AuditLog $auditLog,
        Session $session
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->auditLog = $auditLog;
        $this->session = $session;
    }

    public function index(): void
    {
        $this->app->render('admin/archive', [
            'customers' => $this->db->fetchAll(
                'SELECT id, name, phone, deleted_at
                 FROM customers WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC'
            ),
            'products' => $this->db->fetchAll(
                'SELECT id, name, reference, deleted_at
                 FROM products WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC'
            ),
        ], 'body');
        $this->app->render('layout', ['title' => 'Archives']);
    }

    public function confirmCustomer(string $id): void
    {
        $this->confirm('customers', (int) $id, 'client');
    }

    public function confirmProduct(string $id): void
    {
        $this->confirm('products', (int) $id, 'produit');
    }

    public function deleteCustomer(string $id): void
    {
        $this->deleteArchived('customers', (int) $id, 'client');
    }

    public function deleteProduct(string $id): void
    {
        $this->deleteArchived('products', (int) $id, 'produit');
    }

    private function confirm(string $table, int $id, string $type): void
    {
        $record = $this->db->fetchRow(
            'SELECT id, name FROM ' . $table . ' WHERE id = ? AND deleted_at IS NOT NULL',
            [$id]
        );
        if ($record === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('admin/archive-confirm', [
            'id' => $id,
            'type' => $type,
            'name' => (string) $record['name'],
            'action' => $this->config->baseUrl() . 'admin/archive/' . $table . '/' . $id . '/delete',
        ], 'body');
        $this->app->render('layout', ['title' => 'Confirmer la suppression définitive']);
    }

    private function deleteArchived(string $table, int $id, string $type): void
    {
        $this->db->beginTransaction();
        try {
            $record = $this->db->fetchRow(
                'SELECT id FROM ' . $table . ' WHERE id = ? AND deleted_at IS NOT NULL',
                [$id]
            );
            if ($record === null) {
                $this->db->rollBack();
                $this->app->notFound();
                return;
            }

            $this->db->runQuery(
                'DELETE FROM ' . $table . ' WHERE id = ? AND deleted_at IS NOT NULL',
                [$id]
            );
            $this->auditLog->record(
                (int) $this->session->get('user_id'),
                $type . '.permanently_deleted',
                $type,
                $id
            );
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (strpos($exception->getMessage(), 'FOREIGN KEY constraint failed') !== false) {
                $this->redirectWith(
                    'error',
                    'Suppression impossible : des commandes ou des lignes historiques sont liées à cet élément.',
                    'admin/archive'
                );
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->redirectWith('success', ucfirst($type) . ' supprimé définitivement.', 'admin/archive');
    }

    private function redirectWith(string $type, string $message, string $path): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
        $this->app->redirect($this->config->baseUrl() . $path);
    }
}
