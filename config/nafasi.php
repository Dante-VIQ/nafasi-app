<?php

/*
|--------------------------------------------------------------------------
| Nafasi need catalogue
|--------------------------------------------------------------------------
| Every button a person can tap, which phone line it shows and what a
| provider must be able to do to appear under it. Matching is driven only
| by this file: no free text, no guessing, no diagnosis.
|
| A line or translation with `verified_on` / `sw_reviewed` unset has NOT
| been checked. `php artisan nafasi:check-release` lists them.
*/

return [

    'timezone' => 'Africa/Nairobi',

    // A provider status older than this is shown as "unconfirmed".
    'status_fresh_hours' => 4,

    'radius_km' => 30,
    'wide_radius_km' => 150,
    'max_results' => 3,

    // Search counts below this are never reported.
    'min_reportable_count' => 5,

    'sw_reviewed' => false,

    'lines' => [
        '922' => ['label' => 'Medical emergency', 'sw' => 'Dharura ya kiafya', 'number' => '922', 'verified_on' => null],
        '999' => ['label' => 'Police emergency', 'sw' => 'Dharura ya polisi', 'number' => '999', 'verified_on' => null],
        '1195' => ['label' => 'Gender violence helpline', 'sw' => 'Msaada wa ukatili wa kijinsia', 'number' => '1195', 'verified_on' => null],
        '116' => ['label' => 'Child helpline', 'sw' => 'Msaada kwa watoto', 'number' => '116', 'verified_on' => null],
        'county_fire' => [
            'label' => 'County fire line', 'sw' => 'Zimamoto ya kaunti',
            'by_county' => [
                'Nakuru' => ['number' => '0800724138', 'verified_on' => null],
            ],
            // Shown when we hold no fire line for the county.
            'fallback' => '999',
        ],
        // No helpline has been verified yet. Add the number once one has.
        'crisis_helpline' => ['label' => 'Counselling helpline', 'sw' => 'Msaada wa ushauri', 'number' => null, 'verified_on' => null],
    ],

    // Incoming SMS status updates. Off until NAFASI_SMS_SECRET (24+ random characters) is set.
    'sms' => [
        'secret' => env('NAFASI_SMS_SECRET'),
        // 'africastalking' sends real texts. Anything else only writes them to the log (local testing).
        'driver' => env('NAFASI_SMS_DRIVER'),
        'username' => env('AT_USERNAME'),
        'api_key' => env('AT_API_KEY'),
        'sender_id' => env('AT_SENDER_ID'),
    ],

    // "Request help": text the nearest capable stations. Off until NAFASI_ALERTS=true.
    // Crew links and hospital pre-alert texts. Off until switched on; needs the SMS settings below.
    'crew' => ['enabled' => (bool) env('NAFASI_CREW', false)],

    'missing' => [
        'enabled' => (bool) env('NAFASI_MISSING', false),
        'default_days' => 14,     // an alert lapses by itself unless the officer extends it
        'max_days' => 30,         // longest total life of one alert
        'photo_kb' => 4096,
        'closed_keep_days' => 90, // bare record (no names, photos or sightings) kept for statistics
        'agencies' => ['police' => 'Police', 'child_protection' => 'Child protection officer'],
    ],

    'alerts' => [
        'enabled' => (bool) env('NAFASI_ALERTS', false),
        'stations_per_round' => 3,
        'max_stations' => 9,
        'escalate_after_minutes' => 3,
        'max_requests_per_hour' => 60,   // all callers together: protects the SMS budget
        'callback_keep_hours' => 24,     // how long a caller's number is kept
    ],
    // The code people dial, for example *384*123#. Only printed on the poster.
    'ussd' => ['secret' => env('NAFASI_USSD_SECRET'), 'code' => env('NAFASI_USSD_CODE')],

    // Dispatch: which vehicle answers which kind of need, and how long records are kept.
    'dispatch' => [
        'needs' => [
            'health.life_danger', 'health.birth', 'health.sick_child', 'health.injury', 'health.snake_bite',
            'fire.building', 'fire.bush', 'fire.trapped', 'fire.drowning',
            'security.danger_now', 'security.gender_violence', 'security.child_risk',
        ],
        'service_unit' => ['health' => 'ambulance', 'fire' => 'fire_engine', 'security' => 'police_vehicle'],
        'speed_kmh' => 40,   // rough average road speed for the time estimate
        'detour' => 1.4,     // roads are longer than the straight line
        'location_keep_days' => 7,
        'incident_keep_days' => 90,
    ],

    'capabilities' => [
        'emergency_department', 'delivery', 'c_section', 'child_outpatient', 'antivenom',
        'pharmacy', 'mental_health', 'crisis_support',
        'structural_fire', 'bush_fire', 'auto_extrication', 'water_rescue',
        'police_response', 'post_rape_care', 'gbv_desk', 'child_protection',
    ],

    /*
    | requires_any      a provider needs at least one of these
    | also_show         extra capabilities worth telling the user about
    | lines             `always` shows first; `if_danger` shows as "if in danger"
    | fallback_line     shown only when nothing matches and there is no other line
    | nearest_first     true: distance decides. false: confirmed availability first
    | coverage_first    police and fire: the post responsible for the area leads
    | A provider whose listed hours say it is closed is hidden from every need,
    | unless it has just reported that it is available or busy.
    */
    'needs' => [
        'health.life_danger' => [
            'service' => 'health', 'label' => "Someone's life is in danger", 'sw' => 'Maisha ya mtu yako hatarini',
            'lines' => ['922' => 'always'], 'requires_any' => ['emergency_department'], 'nearest_first' => true,
        ],
        'health.birth' => [
            'service' => 'health', 'label' => 'Giving birth', 'sw' => 'Mama anajifungua',
            'lines' => ['922' => 'if_danger'], 'requires_any' => ['delivery'], 'also_show' => ['c_section'], 'nearest_first' => true,
        ],
        'health.sick_child' => [
            'service' => 'health', 'label' => 'Sick child', 'sw' => 'Mtoto ni mgonjwa',
            'lines' => ['922' => 'if_danger'], 'requires_any' => ['child_outpatient'], 'nearest_first' => false,
        ],
        'health.injury' => [
            'service' => 'health', 'label' => 'Injury or accident', 'sw' => 'Ajali au jeraha',
            'lines' => ['922' => 'always'], 'requires_any' => ['emergency_department'], 'nearest_first' => true,
        ],
        'health.snake_bite' => [
            'service' => 'health', 'label' => 'Snake bite', 'sw' => 'Kuumwa na nyoka',
            'lines' => ['922' => 'always'], 'requires_any' => ['antivenom'], 'nearest_first' => true,
        ],
        'health.medicine' => [
            'service' => 'health', 'label' => 'Need medicine', 'sw' => 'Nahitaji dawa',
            'lines' => [], 'fallback_line' => '922', 'requires_any' => ['pharmacy'], 'nearest_first' => false,
        ],
        'health.talk' => [
            'service' => 'health', 'label' => 'I need someone to talk to', 'sw' => 'Nahitaji mtu wa kuzungumza naye',
            'lines' => ['922' => 'if_danger', 'crisis_helpline' => 'always'], 'requires_any' => ['mental_health', 'crisis_support'], 'nearest_first' => false,
        ],
        'fire.building' => [
            'service' => 'fire', 'label' => 'Building on fire', 'sw' => 'Nyumba inawaka moto',
            'lines' => ['county_fire' => 'always'], 'requires_any' => ['structural_fire'], 'nearest_first' => true, 'coverage_first' => true,
        ],
        'fire.bush' => [
            'service' => 'fire', 'label' => 'Bush or farm fire', 'sw' => 'Moto wa kichaka au shamba',
            'lines' => ['county_fire' => 'always'], 'requires_any' => ['bush_fire'], 'nearest_first' => true, 'coverage_first' => true,
        ],
        'fire.trapped' => [
            'service' => 'fire', 'label' => 'Someone is trapped', 'sw' => 'Mtu amekwama',
            'lines' => ['county_fire' => 'always', '922' => 'always'], 'requires_any' => ['auto_extrication'], 'nearest_first' => true, 'coverage_first' => true,
        ],
        'fire.drowning' => [
            'service' => 'fire', 'label' => 'Someone is drowning', 'sw' => 'Mtu anazama',
            'lines' => ['county_fire' => 'always', '922' => 'always'], 'requires_any' => ['water_rescue'], 'nearest_first' => true, 'coverage_first' => true,
        ],
        'security.danger_now' => [
            'service' => 'security', 'label' => 'I am in danger now', 'sw' => 'Niko hatarini sasa',
            'lines' => ['999' => 'always'], 'requires_any' => ['police_response'], 'nearest_first' => true, 'coverage_first' => true,
        ],
        'security.theft' => [
            'service' => 'security', 'label' => 'Theft or break-in', 'sw' => 'Wizi au kuvunjiwa',
            'lines' => ['999' => 'always'], 'requires_any' => ['police_response'], 'nearest_first' => false, 'coverage_first' => true,
        ],
        'security.gender_violence' => [
            'service' => 'security', 'label' => 'Sexual or gender violence', 'sw' => 'Ukatili wa kijinsia',
            'lines' => ['1195' => 'always', '999' => 'if_danger'], 'requires_any' => ['post_rape_care', 'gbv_desk'], 'nearest_first' => true,
        ],
        'security.child_risk' => [
            'service' => 'security', 'label' => 'A child is at risk', 'sw' => 'Mtoto yuko hatarini',
            'lines' => ['116' => 'always', '999' => 'if_danger'], 'requires_any' => ['child_protection'], 'nearest_first' => true,
        ],
    ],
];
