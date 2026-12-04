<?php

namespace App\Modules\Order\Domain;

/**
 * Pelaku transisi order pada kolom "Aktor" matriks FSD 5.3.2.
 */
enum ActorType: string
{
    case System = 'system';
    case Customer = 'customer';
    case Admin = 'admin';
    case Owner = 'owner';
}
