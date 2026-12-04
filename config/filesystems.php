<?php

// Nafasi takes no uploads, so nothing in storage is ever served over the web.
return [
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false],
    ],
];
