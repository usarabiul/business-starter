<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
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
| Remove:  php artisan package:remove travel  (undoes the install: rows it added, settings it changed,
|          public/themes/<name>, plus all content of the theme's types/terms/inquiries)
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

        $before = self::snapshot();

        general()->fill(['theme' => $name])->save();
        self::forget();
        self::boot();

        if (is_file($installer = self::path($name, 'install.php'))) {
            $run = require $installer;
            if (is_callable($run)) $run($command);
            $say('Demo content installed.');
        }

        self::record($name, $before);

        $say('Active theme: '.self::config('name'));
        return true;
    }

    /* ---------------- install log + remove ---------------- */

    // tables an install can add rows to (generals = settings, logged separately)
    const TRACKED = ['posts', 'post_attributes', 'post_extras', 'attributes', 'media', 'permissions', 'users', 'inquiries', 'reviews', 'subscribers', 'transactions'];

    protected static function snapshot()
    {
        $max = [];
        foreach (self::TRACKED as $table) {
            $max[$table] = (int) DB::table($table)->max('id');
        }
        return ['max' => $max, 'settings' => DB::table('generals')->pluck('value', 'key')->all()];
    }

    // what this install added, kept in generals "package_install_<name>" (merged on re-install,
    // the first install keeps the original setting values)
    protected static function record($name, array $before)
    {
        $log = self::installLog($name);
        foreach ($before['max'] as $table => $max) {
            $ids = DB::table($table)->where('id', '>', $max)->pluck('id')->all();
            $log['rows'][$table] = array_values(array_unique(array_merge($log['rows'][$table] ?? [], $ids)));
        }
        foreach (DB::table('generals')->pluck('value', 'key') as $key => $value) {
            if ($key === 'theme' || str_starts_with($key, 'package_install_') || array_key_exists($key, $log['settings'])) continue;
            $existed = array_key_exists($key, $before['settings']);
            if (!$existed || $before['settings'][$key] !== $value) {
                $log['settings'][$key] = ['existed' => $existed, 'value' => $existed ? $before['settings'][$key] : null, 'new' => $value];
            }
        }
        DB::table('generals')->updateOrInsert(['key' => 'package_install_'.$name], ['value' => json_encode($log)]);
        Settings::forget();
    }

    public static function installLog($name)
    {
        $log = json_decode((string) DB::table('generals')->where('key', 'package_install_'.$name)->value('value'), true);
        return is_array($log) ? $log + ['rows' => [], 'settings' => []] : ['rows' => [], 'settings' => []];
    }

    // everything package:remove will delete: [table => ids], settings to restore
    public static function removalPlan($name)
    {
        $file = self::path($name, 'package.php');
        $config = is_file($file) ? (require $file) : [];
        $log = self::installLog($name);
        $ids = fn($table) => $log['rows'][$table] ?? [];

        // all content of the theme (demo + added later by admins)
        $posts = array_unique(array_merge($ids('posts'), DB::table('posts')->whereIn('type', array_keys($config['types'] ?? []))->pluck('id')->all()));
        $terms = array_unique(array_merge($ids('attributes'), DB::table('attributes')->whereIn('type', array_keys($config['terms'] ?? []))->pluck('id')->all()));
        $inquiryTypes = array_diff(array_keys($config['inquiries'] ?? []), [0]); // 0 = core Contact form
        $users = array_diff($ids('users'), [1]); // never the master admin

        $media = DB::table('media')->whereIn('id', $ids('media'))
            ->orWhere(fn($q) => $q->where('src_type', 1)->whereIn('src_id', $posts ?: [0]))
            ->orWhere(fn($q) => $q->where('src_type', 3)->whereIn('src_id', $terms ?: [0]))
            ->pluck('id')->all();

        $plan = [
            'posts' => $posts,
            'attributes' => $terms,
            'post_attributes' => DB::table('post_attributes')->whereIn('id', $ids('post_attributes'))
                ->orWhereIn('src_id', $posts ?: [0])
                ->orWhere(fn($q) => $q->where('type', 3)->whereIn('reff_id', $terms ?: [0]))
                ->pluck('id')->all(),
            'post_extras' => DB::table('post_extras')->whereIn('id', $ids('post_extras'))->orWhere(fn($q) => $q->where('type', 2)->whereIn('src_id', $posts ?: [0]))->pluck('id')->all(),
            'reviews' => DB::table('reviews')->whereIn('id', $ids('reviews'))->orWhereIn('src_id', $posts ?: [0])->pluck('id')->all(),
            'media' => $media,
            'inquiries' => DB::table('inquiries')->whereIn('id', $ids('inquiries'))->orWhereIn('type', $inquiryTypes ?: [-1])->pluck('id')->all(),
            'users' => array_values($users),
            'permissions' => $ids('permissions'),
            'subscribers' => $ids('subscribers'),
            'transactions' => $ids('transactions'),
        ];

        return [
            'found' => $config || $log['rows'] || $log['settings'],
            'rows' => array_map(fn($list) => array_values(array_unique($list)), $plan),
            'settings' => $log['settings'],
        ];
    }

    public static function remove($name, $command = null, ?array $plan = null)
    {
        $plan = $plan ?: self::removalPlan($name);
        if (!$plan['found']) {
            $command?->error('Nothing to remove for: '.$name);
            return false;
        }

        // active theme: restore every setting its install changed. Another theme active: only the
        // settings nobody changed since (so the other theme's title, logo ... stay)
        $active = self::name() === $name;
        if ($active) {
            general()->fill(['theme' => ''])->save();
        }
        $current = DB::table('generals')->pluck('value', 'key')->all();
        $plan['settings'] = array_filter($plan['settings'], fn($old, $key) => $active || !array_key_exists('new', $old) || ($current[$key] ?? null) === $old['new'], ARRAY_FILTER_USE_BOTH);

        // files of media rows + custom field uploads (deleted after the rows, if nothing else uses them)
        $files = DB::table('media')->whereIn('id', $plan['rows']['media'] ?: [0])->pluck('file_url')->filter()->all();
        foreach (DB::table('post_extras')->whereIn('id', $plan['rows']['post_extras'] ?: [0])->pluck('description') as $value) {
            if (is_string($value) && str_starts_with($value, 'medies/files/')) $files[] = $value;
        }

        DB::transaction(function () use ($plan) {
            foreach ($plan['rows'] as $table => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table($table)->whereIn('id', $chunk)->delete();
                }
            }
            if ($plan['rows']['permissions']) {
                DB::table('users')->whereIn('permission_id', $plan['rows']['permissions'])->update(['permission_id' => null]);
            }
            foreach ($plan['settings'] as $key => $old) {
                $old['existed']
                    ? DB::table('generals')->where('key', $key)->update(['value' => $old['value']])
                    : DB::table('generals')->where('key', $key)->delete();
            }
        });

        foreach (array_unique($files) as $url) {
            if (!DB::table('media')->where('file_url', $url)->exists() && is_file(public_path($url))) @unlink(public_path($url));
        }

        DB::table('generals')->where('key', 'package_install_'.$name)->delete();
        File::deleteDirectory(public_path('themes/'.$name));
        Settings::forget();
        self::forget();

        $command?->info('Theme "'.$name.'" removed. packages/'.$name.' (source) is kept; delete the folder if not needed.');
        return true;
    }
}
