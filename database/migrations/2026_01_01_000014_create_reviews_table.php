<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Service reviews (type 0) and blog comments (type 1).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->integer('src_id')->nullable();
            $table->integer('parent_id')->nullable();
            $table->string('name', 200)->nullable();
            $table->string('email', 200)->nullable();
            $table->string('title', 200)->nullable();
            $table->string('website', 100)->nullable();
            $table->text('description')->nullable();
            $table->integer('rating')->default(0)->comment('1,2,3,4,5,=rating');
            $table->tinyInteger('type')->default(0)->comment('0=review,1=Comments');
            $table->string('status', 20)->nullable()->comment('temp, active, inactive');
            $table->boolean('featured')->default(false);
            $table->integer('addedby_id')->nullable();
            $table->integer('editedby_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
