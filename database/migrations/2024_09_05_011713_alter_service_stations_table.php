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
        Schema::table('service_stations', function (Blueprint $table) {
            // Drop the columns
            $table->dropColumn('address');
            $table->dropColumn('phone');
        });

        Schema::table('service_stations', function (Blueprint $table) {
            // Re-add the columns with nullable option
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('service_stations', function (Blueprint $table) {
            // Drop the columns added in up()
            $table->dropColumn('address');
            $table->dropColumn('phone');
        });

        Schema::table('service_stations', function (Blueprint $table) {
            // Re-add the columns without nullable
            $table->text('address');
            $table->string('phone');
        });
    }
};
