<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Social login accounts linked to users.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_identities', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable();
            $table->string('provider_name', 200)->nullable();
            $table->string('provider_id', 200)->nullable();
            $table->string('provider_token', 200)->nullable();
            $table->string('provider_img_url', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_identities');
    }
};
