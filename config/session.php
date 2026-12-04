<?php

// Files by default: no session table exists.
return [
    'driver' => env('SESSION_DRIVER', 'file'),
    'encrypt' => env('SESSION_ENCRYPT', true),
];
