<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

/*
| Theme packages: packages/<name>/
|   package.php   config: name, user_panel, types (posts.type), terms (attributes.type), inquiries, post_fields, menu
|   views/        frontend theme (layouts, index, pages, blog, user panel ...)  => view('theme::index')
|   assets/       css/js/images, copied to public/themes/<name> on install    => asset(assetLink().'/css/style.css')
|   helpers.php   optional functions of this theme
|   routes.php    optional extra frontend routes
|   install.php   returns function($command){...}  demo pages / menus / content
|
| Active package = Apps Setting key "theme". Empty => no frontend, domain.com goes to /login.
| Install: php artisan package:install travel
*/
class Package
{
    protected static $config = false;

    public static function name()
    {
        try {
            $name = (string) general()->theme;
        } catch (\Illuminate\Database\QueryException $e) {
            return null; // fresh install: generals table not migrated yet
        }
        return ($name !== '' && is_file(self::path($name).'/package.php')) ? $name : null;
    }

    public static function path($name = null, $file = '')
    {
        $name = $name ?: self::name();
        return base_path('packages/'.$name).($file ? '/'.$file : '');
    }

    public static function available()
    {
        $list = [];
        foreach (glob(base_path('packages/*/package.php')) as $file) {
            $name = basename(dirname($file));
            $list[$name] = (require $file)['name'] ?? $name;
        }
        return $list;
    }

    public static function config($key = null, $default = null)
    {
        if (self::$config === false) {
            $name = self::name();
            self::$config = $name ? (require self::path($name, 'package.php')) : [];
        }
        return $key ? data_get(self::$config, $key, $default) : self::$config;
    }

    public static function forget()
    {
        self::$config = false;
    }

    public static function active()
    {
        return self::name() !== null;
    }

    public static function userPanel()
    {
        return (bool) self::config('user_panel', false);
    }

    // posts.type => type config (key, label, singular, slug, fields, terms ...)
    public static function types()
    {
        $types = [];
        foreach (self::config('types', []) as $id => $t) {
            $types[(int)$id] = $t + ['id' => (int)$id, 'singular' => $t['label'], 'icon' => 'fa-file', 'slug' => null, 'terms' => [], 'fields' => [], 'editor' => true, 'gallery' => false, 'excerpt' => true, 'columns' => [], 'per_page' => 12];
        }
        return $types;
    }

    public static function type($id)
    {
        return self::types()[(int)$id] ?? null;
    }

    public static function typeByKey($key)
    {
        foreach (self::types() as $t) {
            if ($t['key'] === $key) return $t;
        }
        return null;
    }

    // attributes.type => term config (key, label, singular, slug, image, parent ...)
    public static function terms()
    {
        $terms = [];
        foreach (self::config('terms', []) as $id => $t) {
            $terms[(int)$id] = $t + ['id' => (int)$id, 'singular' => $t['label'], 'icon' => 'fa-tags', 'slug' => null, 'image' => true, 'parent' => true];
        }
        return $terms;
    }

    public static function term($id)
    {
        return self::terms()[(int)$id] ?? null;
    }

    public static function termByKey($key)
    {
        foreach (self::terms() as $t) {
            if ($t['key'] === $key) return $t;
        }
        return null;
    }

    // Called from AppServiceProvider::boot
    public static function boot()
    {
        $name = self::name();
        if (!$name) return;

        View::addNamespace('theme', self::path($name, 'views'));

        if (is_file($helpers = self::path($name, 'helpers.php'))) {
            require_once $helpers;
        }

        // inquiry forms + post fields of the package (config/fields.php keeps the basic ones)
        foreach (self::config('inquiries', []) as $id => $form) {
            config(['fields.inquiry.types.'.$id => $form]);
        }
        if ($fields = self::config('post_fields')) {
            config(['fields.posts.post' => array_merge(config('fields.posts.post', []), $fields)]);
        }

        // role permission matrix: one module per content type / term
        $group = [];
        foreach (self::types() as $t) {
            $group[$t['key']] = [$t['label'], $t['icon'], ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']];
        }
        foreach (self::terms() as $t) {
            $group[$t['key']] = [$t['label'], $t['icon'], ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']];
        }
        if ($group) {
            config(['permissions.groups.'.self::config('name', 'Package') => $group]);
        }
    }

    // Frontend routes of content types / terms (called in routes/web.php before the page catch-all)
    public static function routes()
    {
        if (!self::active()) return;

        if (is_file($routes = self::path(null, 'routes.php'))) {
            require $routes;
        }

        $controller = \App\Http\Controllers\Welcome\WelcomeController::class;
        foreach (self::types() as $t) {
            if (!$t['slug']) continue;
            Route::get('/'.$t['slug'], [$controller, 'contentList'])->defaults('typeId', $t['id'])->name('content.'.$t['key']);
            Route::get('/'.$t['slug'].'/{slug}', [$controller, 'contentView'])->defaults('typeId', $t['id'])->name('content.'.$t['key'].'.view');
        }
        foreach (self::terms() as $t) {
            if (!$t['slug']) continue;
            Route::get('/'.$t['slug'].'/{slug}', [$controller, 'termView'])->defaults('termId', $t['id'])->name('term.'.$t['key']);
        }
    }

    // Grouped admin sidebar items of the package
    public static function adminMenu()
    {
        $items = [];
        foreach (self::types() as $t) {
            $items[] = ['label' => $t['label'], 'can' => $t['key'].'.list', 'route' => route('admin.content', $t['key']), 'active' => 'admin/content/'.$t['key'].'*'];
        }
        foreach (self::terms() as $t) {
            $items[] = ['label' => $t['label'], 'can' => $t['key'].'.list', 'route' => route('admin.terms', $t['key']), 'active' => 'admin/terms/'.$t['key'].'*'];
        }
        return $items;
    }

    // php artisan package:install <name>   (name "none" => no theme)
    public static function install($name, $command = null)
    {
        $say = fn($m) => $command ? $command->info($m) : null;

        if ($name === 'none') {
            general()->fill(['theme' => ''])->save();
            self::forget();
            $say('Theme removed. domain.com now goes to /login.');
            return true;
        }

        if (!is_file(self::path($name, 'package.php'))) {
            $command?->error('Package not found: packages/'.$name);
            return false;
        }

        // assets => public/themes/<name>
        if (is_dir($assets = self::path($name, 'assets'))) {
            File::deleteDirectory(public_path('themes/'.$name));
            File::copyDirectory($assets, public_path('themes/'.$name));
            $say('Assets copied to public/themes/'.$name);
        }

        general()->fill(['theme' => $name])->save();
        self::forget();
        self::boot();

        if (is_file($installer = self::path($name, 'install.php'))) {
            $run = require $installer;
            if (is_callable($run)) $run($command);
            $say('Demo content installed.');
        }

        $say('Active theme: '.self::config('name'));
        return true;
    }
}
