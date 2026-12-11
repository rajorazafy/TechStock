<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Utils\Config;
use DateTimeImmutable;
use DateTimeZone;
use flight\Engine;

final class AdminAuditLogController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(Engine $app, Config $config, AuditLog $auditLog)
    {
        $this->app = $app;
        $this->config = $config;
        $this->auditLog = $auditLog;
    }

    public function index(): void
    {
        $filters = [
            'action' => substr($this->queryValue('action'), 0, 120),
            'user_id' => 0,
            'date_from' => $this->queryValue('date_from'),
            'date_to' => $this->queryValue('date_to'),
            'created_from' => '',
            'created_before' => '',
        ];
        $errors = [];
        $userId = $this->queryValue('user_id');
        if ($userId !== '') {
            $parsedUserId = filter_var($userId, FILTER_VALIDATE_INT);
            if ($parsedUserId === false || $parsedUserId < 1) {
                $errors['user_id'] = 'Choisissez un utilisateur valide.';
            } else {
                $filters['user_id'] = $parsedUserId;
            }
        }
        foreach (['date_from', 'date_to'] as $dateField) {
            if ($filters[$dateField] !== '' && !$this->isDate($filters[$dateField])) {
                $errors[$dateField] = 'Saisissez une date valide.';
            }
        }
        if ($errors === []) {
            $timezone = new DateTimeZone(date_default_timezone_get());
            $utc = new DateTimeZone('UTC');
            if ($filters['date_from'] !== '') {
                $filters['created_from'] = (new DateTimeImmutable($filters['date_from'], $timezone))
                    ->setTime(0, 0)
                    ->setTimezone($utc)
                    ->format('Y-m-d H:i:s');
            }
            if ($filters['date_to'] !== '') {
                $filters['created_before'] = (new DateTimeImmutable($filters['date_to'], $timezone))
                    ->modify('+1 day')
                    ->setTime(0, 0)
                    ->setTimezone($utc)
                    ->format('Y-m-d H:i:s');
            }
            if ($filters['date_from'] !== '' && $filters['date_to'] !== ''
                && $filters['date_from'] > $filters['date_to']) {
                $errors['date_to'] = 'La date de fin doit être postérieure ou égale à la date de début.';
            }
        }

        $pageValue = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = $pageValue === false || $pageValue < 1 ? 1 : $pageValue;
        $perPage = max(1, (int) $this->config->get('pagination.per_page', 10));
        $result = $errors === []
            ? $this->auditLog->browse($filters, $perPage, $page)
            : ['entries' => [], 'total' => 0, 'pages' => 1, 'page' => 1];
        $options = $this->auditLog->filterOptions();
        $query = http_build_query([
            'action' => $filters['action'],
            'user_id' => $filters['user_id'],
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
        ]);

        $this->app->render('admin/audit-log', [
            'entries' => $result['entries'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'filters' => $filters,
            'errors' => $errors,
            'actions' => $options['actions'],
            'users' => $options['users'],
            'query' => $query,
        ], 'body');
        $this->app->render('layout', ['title' => 'Journal des actions']);
    }

    public function show(string $id): void
    {
        $parsedId = filter_var($id, FILTER_VALIDATE_INT);
        $entry = $parsedId === false || $parsedId < 1
            ? null
            : $this->auditLog->find($parsedId);
        if ($entry === null) {
            $this->app->notFound();
            return;
        }

        $this->app->render('admin/audit-log-detail', ['entry' => $entry], 'body');
        $this->app->render('layout', ['title' => 'Détail du journal']);
    }

    private function queryValue(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private function isDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        return $date !== false
            && $date->format('Y-m-d') === $value
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }
}
