<?php

use Illuminate\Support\Facades\Route;

// The Vue app handles all pages. API, docs, file and health-check routes are excluded.
Route::view('/{any?}', 'app')->where('any', '^(?!api|storage|sanctum|up|docs).*$');
