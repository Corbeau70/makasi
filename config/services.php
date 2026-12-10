<?php
declare(strict_types=1);

use App\Core\Env;

// Prestataires de paiement (adaptateurs indépendants — CDC technique §9.4)
return [
    'payment' => [
        'mode' => Env::get('PAYMENT_MODE', 'simulation'),   // simulation | (futurs adaptateurs)
        'methods' => [
            'airtel_money' => ['label' => 'Airtel Money',    'hint' => 'Paiement mobile'],
            'moov_money'   => ['label' => 'Moov Money',      'hint' => 'Paiement mobile'],
            'card'         => ['label' => 'Carte bancaire',  'hint' => 'Visa / Mastercard'],
        ],
    ],
];
