<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Theme packages (packages/<name>): php artisan package:list / package:install travel / package:install none
Artisan::command('package:list', function () {
    $active = \App\Support\Package::name();
    foreach (\App\Support\Package::available() as $name => $label) {
        $this->line(($name === $active ? '* ' : '  ').str_pad($name, 12).$label);
    }
    if (!$active) $this->comment('No active theme (domain.com goes to /login).');
})->purpose('List theme packages');

Artisan::command('package:install {name}', function ($name) {
    return \App\Support\Package::install($name, $this) ? 0 : 1;
})->purpose('Activate a theme package: copy assets, set theme, install demo content (name "none" = no theme)');
