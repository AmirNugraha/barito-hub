<?php

use App\Providers\AppServiceProvider;
use App\Shared\Providers\ModuleServiceProvider;
use App\Shared\Providers\SharedServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    ModuleServiceProvider::class,
];
