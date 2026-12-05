<?php

return [
    'name'        => 'Tanzania',
    'code'        => 'TZ',
    'currency'    => 'TZS',
    'timezone'    => 'Africa/Dar_es_Salaam',

    'emergency' => [
        'general'   => '112',
        'police'    => '112',
        'ambulance' => '114',
        'fire'      => '114',
        'crisis'    => '1190',
    ],

    'healthcare_levels' => [
        1 => 'Community Health Worker',
        2 => 'Dispensary',
        3 => 'Health Centre',
        4 => 'District Hospital',
        5 => 'Regional Referral Hospital',
        6 => 'National Hospital',
    ],

    'languages' => [
        'sw' => 'Swahili',
        'en' => 'English',
    ],

    'pricing' => [
        'chemist'    => 5000,
        'clinic'     => 15000,
        'hospital'   => 50000,
        'government' => 10000,
    ],

    'payment_methods' => [
        'mpesa'   => 'M‑Pesa',
        'tigopesa'=> 'Tigo Pesa',
        'airtel'  => 'Airtel Money',
        'cash'    => 'Cash',
        'nhif'    => 'NHIF',
    ],
];