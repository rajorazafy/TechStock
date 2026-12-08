<?php

/**
 * Droits d'accès : une action => les rôles autorisés.
 * Le visiteur (non connecté) n'a aucun de ces droits.
 * Pour changer un droit, modifier uniquement ce fichier.
 */

return [
    'customers.view'   => ['user', 'manager', 'admin'],
    'customers.create' => ['user', 'admin'],
    'customers.update' => ['user', 'admin'],
    'customers.delete' => ['admin'],
    'accounts.manage'  => ['admin'], // liste, activation, désactivation
    'accounts.role'    => ['admin'], // changement de rôle
    'dashboard.view'   => ['manager', 'admin'],
    'products.view'    => ['user', 'manager', 'admin'],
    'products.manage'  => ['manager', 'admin'],
    'orders.access'    => ['user', 'manager', 'admin'],
];
