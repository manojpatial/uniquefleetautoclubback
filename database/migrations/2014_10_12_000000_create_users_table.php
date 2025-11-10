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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('firstName', 255)->nullable();
            $table->string('lastName', 255)->nullable();
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->text('description')->nullable();
            $table->string('dateOfBirth')->nullable();
            $table->string('ipAddress')->nullable();
            $table->string('password')->nullable();
            $table->enum('gender', ['Male', 'Female', 'Other'])->default('Male');
            $table->enum('userType', ['super-admin', 'admin', 'seller', 'member', 'sub-admin'])->default('member');
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->timestamp('emailVerifiedAt')->nullable();
            $table->timestamp('lastLogin')->nullable();
            $table->rememberToken();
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
        Schema::dropIfExists('users');
    }
};
