<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Uploaded files and where they are used (src_type, use_Of_file).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->integer('src_id')->nullable();
            $table->tinyInteger('src_type')->default(0)->comment('0=media, 1=post, 2=category, 3=attribute, 4=Menus, 5=review, 6=Users 7=General');
            $table->tinyInteger('use_Of_file')->default(0)->comment('0=media, 1=image, 2=banner, gallery, 4=icon');
            $table->tinyInteger('file_type')->default(0)->comment('0=unknown, 1=image, 2=pdf, 3=doc 4=Zip, rar, 5 = Vedio, 6=audio');
            $table->string('file_name', 200)->nullable();
            $table->string('file_rename', 200)->nullable();
            $table->string('alt_text', 200)->nullable();
            $table->string('caption', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('file_url', 100)->nullable();
            $table->string('file_url_sm', 100)->nullable();
            $table->string('file_url_md', 100)->nullable();
            $table->string('file_url_lg', 100)->nullable();
            $table->string('file_size', 100)->nullable();
            $table->string('file_path', 100)->nullable();
            $table->string('mine_type', 100)->nullable();
            $table->integer('drag')->default(0);
            $table->integer('addedby_id')->nullable();
            $table->integer('editedby_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
