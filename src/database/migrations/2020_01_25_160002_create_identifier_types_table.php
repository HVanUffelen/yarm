<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIdentifierTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('identifier_types')) {
            Schema::create('identifier_types', function (Blueprint $table) {
                $table->bigIncrements('id')->unique();
                $table->string('name', 100)->nullable(true)->default(NULL);
                $table->enum('enabled', ['true', 'false'])->default('true');
                $table->timestamps();
            });
        }
    }
    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('identifier_types');
    }
}
