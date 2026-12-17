<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Payment transactions.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->integer('src_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->string('billing_name', 100)->nullable();
            $table->string('billing_mobile', 100)->nullable();
            $table->string('billing_email', 100)->nullable();
            $table->text('billing_address')->nullable();
            $table->text('billing_note')->nullable();
            $table->string('transection_id', 100)->nullable();
            $table->string('payment_method', 100)->nullable();
            $table->float('balance', 24)->default(0);
            $table->string('currency', 10)->nullable();
            $table->tinyInteger('type')->default(0)->comment('0=order, 1=Recharge, 2=Refund');
            $table->string('status', 20)->nullable()->comment('pending, fail, cancel, success');
            $table->integer('addedby_id')->nullable();
            $table->integer('editedby_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
