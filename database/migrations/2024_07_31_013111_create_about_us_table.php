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
        Schema::create('about_us', function (Blueprint $table) {
            $table->id();
            $table->longText('content');
            $table->longText('headingOne');
            $table->longText('headingTwo');
            $table->longText('headingThree');
            $table->longText('headingFour');
            $table->longText('descriptionOne');
            $table->longText('descriptionTwo');
            $table->longText('descriptionThree');
            $table->longText('descriptionFour');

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
        Schema::dropIfExists('about_us');
    }
};
