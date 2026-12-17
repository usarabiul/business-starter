<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pages, blog posts and services (type).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200)->nullable();
            $table->string('slug', 250)->nullable();
            $table->boolean('auto_slug')->default(false);
            $table->text('short_description')->nullable();
            $table->text('description')->nullable();
            $table->string('seo_title', 100)->nullable();
            $table->text('seo_description')->nullable();
            $table->text('seo_keyword')->nullable();
            $table->text('tags')->nullable();
            $table->bigInteger('view')->default(0);
            $table->string('template', 100)->nullable();
            $table->tinyInteger('type')->default(0)->comment('0=Page, 1=Post, 3=Service');
            $table->string('status', 20)->default('temp')->comment('temp,active,inactive');
            $table->boolean('featured')->default(false);
            $table->integer('addedby_id')->nullable();
            $table->integer('editedby_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
