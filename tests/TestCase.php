<?php

namespace Tests;

use App\Models\User;
use App\Support\Package;
use App\Support\Settings;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;

abstract class TestCase extends BaseTestCase
{
    /**
     * Fresh database (database/testing.sqlite) + optional package install,
     * then boot the app again so the package routes / views are registered.
     */
    public function freshSite(?string $package = null): static
    {
        $db = config('database.connections.sqlite.database');
        if (config('database.default') === 'sqlite' && $db !== ':memory:' && !file_exists($db)) {
            touch($db);
        }

        Artisan::call('migrate:fresh', ['--force' => true]);
        Settings::forget();
        Package::forget();

        if ($package) {
            Artisan::call('package:install', ['name' => $package]);
        }

        Settings::forget();
        Package::forget();
        $this->refreshApplication();

        return $this;
    }

    // master admin from the users migration (admin@gmail.com)
    public function admin(): User
    {
        return User::where('email', 'admin@gmail.com')->firstOrFail();
    }

    public function userByEmail(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }
}
