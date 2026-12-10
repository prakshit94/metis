<?php

use App\Providers\AppServiceProvider;
use App\Providers\EventServiceProvider;
use App\Providers\TripServiceProvider;

return [
    AppServiceProvider::class,
    TripServiceProvider::class,
    EventServiceProvider::class,
    \App\Storefront\Providers\StorefrontServiceProvider::class,
];
