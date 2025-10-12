<?php

return [
    App\Providers\AppServiceProvider::class,
         App\Providers\AppServiceProvider::class,
        App\Providers\AuthServiceProvider::class,
        // App\Providers\BroadcastServiceProvider::class,
        App\Providers\EventServiceProvider::class,
        App\Providers\RouteServiceProvider::class,
        Barryvdh\Elfinder\ElfinderServiceProvider::class,
        //them cho recaptcha
        Anhskohbo\NoCaptcha\NoCaptchaServiceProvider::class,
        Maatwebsite\Excel\ExcelServiceProvider::class,
];
