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
        Schema::table('contact_us', function (Blueprint $table) {
            // Drop the columns
            $table->dropColumn('name');
            $table->dropColumn('email');
        });

        Schema::table('contact_us', function (Blueprint $table) {
            // Re-add the columns with nullable option
            $table->string('name')->nullable();
            $table->string('email')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('contact_us', function (Blueprint $table) {
            // Drop the columns added in up()
            $table->dropColumn('name');
            $table->dropColumn('email');
        });

        Schema::table('contact_us', function (Blueprint $table) {
            // Re-add the columns without nullable
            $table->string('name');
            $table->string('email');
        });
    }
};
