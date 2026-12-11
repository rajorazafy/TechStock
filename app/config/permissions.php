<?php

/**
 * Droits d'accès : une action => les rôles autorisés.
 * Le visiteur (non connecté) n'a aucun de ces droits.
 * Pour changer un droit, modifier uniquement ce fichier.
 */

return [
    'customers.view'   => ['manager', 'admin'],
    'customers.create' => ['manager', 'admin'],
    'customers.update' => ['manager', 'admin'],
    'customers.delete' => ['admin'],
    'accounts.manage'  => ['admin'], // liste, activation, désactivation
    'accounts.role'    => ['admin'], // changement de rôle
    'archive.manage'   => ['admin'], // consultation et suppression définitive des archives
    'audit.view'       => ['admin'],
    'categories.delete' => ['admin'],
    'dashboard.view'   => ['manager', 'admin'],
    'products.manage'   => ['manager', 'admin'],
    'categories.manage' => ['manager', 'admin'],
    'orders.access'     => ['user', 'manager', 'admin'],
];
