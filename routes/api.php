<?php

use Illuminate\Support\Facades\Route;
use App\Helpers\RoutesLoader;


Route::prefix('')
    ->group(function () {
        // here you will find all the routes defined for the v1 api that are under
        RoutesLoader::includeRouteFiles(__DIR__ . '/api');
    });
