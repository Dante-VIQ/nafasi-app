<?php

// Files by default, so sign-in limits work even if .env leaves this out.
return ['default' => env('CACHE_STORE', 'file')];
