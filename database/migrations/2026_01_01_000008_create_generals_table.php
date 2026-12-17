<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Site settings: one row per setting (key = value). Read with general()->key.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generals', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->longText('value')->nullable();
        });

        // default settings (other keys are added when saved from Settings)
        $defaults = [
            'title' => 'Business Starter',
            'subtitle' => 'Your trusted partner',
            'email' => 'info@example.com',
            'copyright_text' => 'All rights reserved.',
            'theme' => '', // theme package name (packages/<name>), set by: php artisan package:install <name>
            'adminTheme' => 'admin',
            'currency_decimal' => '0',
            'currency_position' => '0',
            'balance' => '0',
            'mail_status' => '0',
            'sms_status' => '0',
            'login_status' => '1',
            'register_status' => '1',
            'forgot_password_status' => '1',
            'login_otp' => '0',
            'register_otp' => '0',
            'google_login' => '0',
            'facebook_login' => '0',
            'twitter_login' => '0',
        ];
        foreach ($defaults as $key => $value) {
            DB::table('generals')->insert(['key' => $key, 'value' => $value]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('generals');
    }
};
