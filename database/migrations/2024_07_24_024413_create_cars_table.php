<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            // $table->unsignedBigInteger('subscriptionId');
            $table->unsignedBigInteger('userId');
            $table->string('make');
            $table->string('model');
            $table->string('year');
            $table->string('vin');
            $table->enum('status', ['Active', 'Inactive'])->default('InActive');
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
        Schema::dropIfExists('cars');
    }
};
