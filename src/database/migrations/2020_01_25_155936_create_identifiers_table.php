<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateIdentifiersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('identifiers')){
        Schema::create('identifiers', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->bigInteger('ref_id')->default(0);
            $table->bigInteger('file_id')->default(0);
            $table->bigInteger('license_id')->default(0);
            $table->bigInteger('identifier_type_id')->default(0);
            $table->string('value',400)->nullable(true)->default(NULL);
            $table->string('comment',255)->nullable(true)->default(NULL);
            //$table->smallInteger('conv_status')->default(0);
            //$table->string('conv_error',100)->nullable(true)->default(NULL);
            $table->smallInteger('tei')->default(0);
            //$table->timestamps();
            $table->timestamp('created_at')->useCurrent();
            $updatedAt = $table->timestamp('updated_at')->useCurrent();
            if (DB::connection()->getDriverName() === 'mysql') {
                $updatedAt->useCurrentOnUpdate();
            }
        });}
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('identifiers');
    }
}
