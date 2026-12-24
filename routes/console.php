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

// undo package:install: rows it added, settings it changed, public/themes/<name>,
// plus all content of the theme's types/terms/inquiries (also added later by admins)
Artisan::command('package:remove {name} {--force : do not ask}', function ($name) {
    $plan = \App\Support\Package::removalPlan($name);
    if (!$plan['found']) {
        $this->error('Nothing to remove for: '.$name);
        return 1;
    }
    $this->warn('This deletes for theme "'.$name.'":');
    foreach ($plan['rows'] as $table => $ids) {
        if ($ids) $this->line('  '.str_pad($table, 16).count($ids).' row(s)');
    }
    if ($plan['settings']) $this->line('  settings        '.count($plan['settings']).' restored to before install');
    $this->line('  public/themes/'.$name.' folder');
    if (!$this->option('force') && !$this->confirm('Delete all of this? It cannot be undone.')) {
        $this->comment('Cancelled.');
        return 1;
    }
    return \App\Support\Package::remove($name, $this, $plan) ? 0 : 1;
})->purpose('Remove a theme package and everything its install added (asks first)');
