<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fromUserId')->nullable();
            $table->unsignedBigInteger('toUserId')->nullable();
            $table->unsignedBigInteger('subscriptionId')->nullable();
            $table->unsignedBigInteger('planId')->nullable();
            $table->string('stripeId')->nullable();
            $table->string('userName')->nullable();
            $table->decimal('amount');
            $table->text('description')->nullable();
            $table->enum('type', ['Wallet', 'Subscription', 'Payout'])->default('Subscription');
            $table->enum('paymentStatus', ['PaymentInitiate', 'PaymentPending', 'PaymentApproved', 'PaymentCancelled', 'Complete', 'Cancelled'])->default('PaymentInitiate');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transactions');
    }
};
