<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Extra rows of a post (metas etc, type).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_extras', function (Blueprint $table) {
            $table->id();
            $table->integer('src_id')->nullable();
            $table->string('name', 200)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('mobile', 100)->nullable();
            $table->text('description')->nullable();
            $table->integer('parent_id')->nullable();
            $table->integer('drag')->default(0);
            $table->string('status', 20)->nullable()->comment('temp, active, inactive');
            $table->tinyInteger('type')->default(0)->comment('0=Page,1=Subscribe');
            $table->integer('addedby_id')->nullable();
            $table->integer('editedby_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_extras');
    }
};
