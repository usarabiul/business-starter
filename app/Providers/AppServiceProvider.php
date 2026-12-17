<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin role permissions: abilities like "posts.add" (config/permissions.php)
        \Gate::before(function ($user, $ability) {
            if (str_contains($ability, '.') && method_exists($user, 'hasPermission')) {
                return $user->hasPermission($ability);
            }
        });

        // site settings => social login + mail config. Skipped on a fresh install (no generals table yet, e.g. php artisan migrate)
        try {
            $general = general();
        } catch (\Illuminate\Database\QueryException $e) {
            return;
        }
        if (!$general) {
            return;
        }

        \Config::set("services.facebook.client_id", $general->fb_app_id);
        \Config::set("services.facebook.client_secret", $general->fb_app_secret);
        \Config::set("services.facebook.redirect", $general->fb_app_redirect_url);

        \Config::set("services.google.client_id", $general->google_client_id);
        \Config::set("services.google.client_secret", $general->google_client_secret);
        \Config::set("services.google.redirect", $general->google_client_redirect_url);

        \Config::set("mail.mailers.smtp.transport", $general->mail_driver);
        \Config::set("mail.mailers.smtp.host", $general->mail_host);
        \Config::set("mail.mailers.smtp.port", $general->mail_port);
        \Config::set("mail.mailers.smtp.encryption", $general->mail_encryption);
        \Config::set("mail.mailers.smtp.username", $general->mail_username);
        \Config::set("mail.mailers.smtp.password", $general->mail_password);

        // active theme package (packages/<name>): theme:: views, helpers, forms, permissions
        \App\Support\Package::boot();
    }
}
