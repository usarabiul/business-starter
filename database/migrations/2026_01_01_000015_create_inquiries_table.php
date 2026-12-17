<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Contact / booking / quote form submissions.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('type')->default(0)->comment('config fields.inquiry.types: 0=Contact,1=Booking,2=Quote');
            $table->unsignedBigInteger('src_id')->nullable()->comment('posts.id (service/page) the form was sent from');
            $table->string('name', 200);
            $table->string('email', 200)->nullable();
            $table->string('mobile', 30)->nullable();
            $table->string('subject', 250)->nullable();
            $table->text('message')->nullable();
            $table->json('data')->nullable()->comment('extra form fields');
            $table->string('status', 20)->default('new')->comment('new, contacted, confirmed, closed, spam');
            $table->text('note')->nullable()->comment('admin note');
            $table->string('page_url', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('editedby_id')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index('src_id');
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
