<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

// Users: admins (admin=1, permission_id = role) and customers (customer=1).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->integer('permission_id')->nullable();
            $table->string('name', 100)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('mobile', 100)->nullable();
            $table->text('profile')->nullable();
            $table->text('address_line1')->nullable();
            $table->text('address_line2')->nullable();
            $table->string('postal_address', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('division', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('marital_status', 20)->nullable();
            $table->boolean('login_status')->default(true);
            $table->boolean('status')->default(true);
            $table->boolean('featured')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 100);
            $table->text('password_show')->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->string('api_token', 100)->nullable();
            $table->string('device_key', 100)->nullable();
            $table->json('otp')->nullable();
            $table->float('balance', 24)->default(0);
            $table->boolean('subscriber')->default(false);
            $table->boolean('customer')->default(true);
            $table->boolean('business')->default(false);
            $table->boolean('admin')->default(false);
            $table->integer('addedby_id')->nullable();
            $table->timestamp('addedby_at')->nullable();
            $table->json('notifications_seen')->nullable();
            $table->timestamps();
            $table->unique('email');
        });

        // default Master Admin login (change after first login): admin@gmail.com / 123456789
        if (!DB::table('users')->where('id', 1)->exists()) {
            DB::table('users')->insert([
                'id' => 1,
                'permission_id' => 1,
                'name' => 'admin',
                'email' => 'admin@gmail.com',
                'password' => Hash::make('123456789'),
                'email_verified_at' => now(),
                'admin' => true,
                'customer' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
