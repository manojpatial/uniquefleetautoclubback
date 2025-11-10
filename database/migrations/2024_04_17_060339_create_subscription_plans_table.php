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
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('stripePlanId')->nullable();
            $table->string('stripeProductId')->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 8, 2);
            // Specifies billing frequency. Either day, week, month or year.
            $table->enum('duration', ['day', 'week', 'month', 'year'])->default('month');
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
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
        Schema::dropIfExists('subscription_plans');
    }
};
