<?php
// config/regions/kenya.php

return [
    'name'        => 'Kenya',
    'code'        => 'KE',
    'currency'    => 'KES',
    'timezone'    => 'Africa/Nairobi',

    // Emergency numbers
    'emergency' => [
        'general'    => '999',
        'police'     => '999',
        'ambulance'  => '999',
        'fire'       => '999',
        'crisis'     => '1190',
        'gbv'        => '1195',
        'child'      => '116',
    ],

    // Healthcare system levels
    'healthcare_levels' => [
        1 => 'Community Health Worker',
        2 => 'Dispensary',
        3 => 'Health Centre',
        4 => 'Sub‑County Hospital',
        5 => 'County Referral Hospital',
        6 => 'National Teaching & Referral Hospital',
    ],

    // Facility types specific to this country
    'facility_types' => [
        'hospital'               => 'General Hospital',
        'hospital_emergency'     => 'Hospital with Emergency Department',
        'hospital_psychiatric'   => 'Psychiatric Hospital',
        'health_centre'          => 'Health Centre',
        'dispensary'             => 'Dispensary',
        'pharmacy'               => 'Pharmacy',
        'urgent_care'            => 'Urgent Care Centre',
        'maternity_home'         => 'Maternity / Birthing Centre',
        'dialysis_centre'        => 'Dialysis Centre',
        'dental_clinic'          => 'Dental Clinic',
        'eye_clinic'             => 'Eye Clinic',
        'rehab_centre'           => 'Rehabilitation Centre',
        'laboratory'             => 'Diagnostic Laboratory',
        'imaging_centre'         => 'Imaging Centre',
        'ambulance_service'      => 'Ambulance Service',
        'fire_station'           => 'Fire Station',
        'police_station'         => 'Police Station',
        'mental_health_crisis'   => 'Mental Health Crisis Centre',
        'gbv_safe_house'         => 'GBV Safe House',
    ],

    // Languages supported in this region
    'languages' => [
        'sw'    => 'Swahili',
        'en'    => 'English',
        'sheng' => 'Sheng',
    ],

    // Payment methods available
    'payment_methods' => [
        'mpesa'     => 'M‑Pesa',
        'airtel'    => 'Airtel Money',
        'cash'      => 'Cash',
        'nhif'      => 'NHIF',
        'insurance' => 'Private Insurance',
    ],

    // Subscription pricing (in local currency)
    'pricing' => [
        'chemist'    => 500,
        'clinic'     => 1500,
        'hospital'   => 5000,
        'government' => 1000,
        'enterprise' => 'custom',
    ],

    // Regional routing rules (overrides the generic risk assessor)
    'routing_rules' => [
        'snakebite_requires_antivenom_check' => true,
        'maternal_emergency_prefer_female_provider' => true,
    ],
];