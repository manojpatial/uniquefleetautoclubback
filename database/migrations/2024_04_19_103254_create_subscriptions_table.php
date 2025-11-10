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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->unsignedBigInteger('planId');
            $table->string('userName');
            $table->string('amount')->nullable();
            $table->string('startDate');
            $table->string('endDate');
            $table->string('stripeId')->nullable();
            $table->enum('subscriptionStatus', ['PaymentInitiate', 'PaymentPending', 'PaymentApproved', 'PaymentCancelled'])->default('PaymentInitiate');
            $table->enum('status', ['active', 'inactive'])->default('active');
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
        Schema::dropIfExists('subscriptions');
    }
};
