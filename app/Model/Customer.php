<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * Modèle ActiveRecord de la table customers (exemple, utilisé à l'étape 6).
 *
 * @property int         $id
 * @property string      $name
 * @property string      $phone
 * @property string|null $address
 * @property string|null $created_at
 * @property string|null $deleted_at
 */
class Customer extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection connexion PDO / SimplePdo
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'customers');
    }
}
