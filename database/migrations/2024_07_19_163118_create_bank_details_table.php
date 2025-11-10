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
        Schema::create('bank_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId')->unsigned();
            $table->string('accountTitle')->nullable();
            $table->string('stripeConnectedId')->nullable();
            $table->text('stripeConnectToken')->nullable();
            $table->string('stripeBankAccountId')->nullable();

            $table->string('email')->nullable();
            $table->string('firstName')->nullable();
            $table->string('lastName')->nullable();
            $table->string('accountNo')->nullable();
            $table->string('description')->nullable();

            $table->enum('connectionStatus', ['Pending', 'Connected','Failed'])->default('Pending');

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
        Schema::dropIfExists('bank_details');
    }
};