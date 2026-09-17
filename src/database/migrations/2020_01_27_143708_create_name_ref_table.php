<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNameRefTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('name_ref')){
        Schema::create('name_ref', function (Blueprint $table) {
            $table->bigIncrements('id')->unique();
            $table->bigInteger('ref_id')->default(NULL);;
            $table->index(['ref_id'])->default(NULL);;
            $table->bigInteger('name_id')->default(NULL);;
            $table->index(['name_id'])->default(NULL);;
            $table->bigInteger('role_id')->default(NULL);;
            $table->index(['role_id'])->default(NULL);;
            $table->index(['role_id', 'ref_id', 'name_id'], 'idx_name_ref_role_ref_name');
            $table->index(['ref_id', 'role_id'], 'idx_name_ref_ref_role');
            $table->Integer('position')->default(NULL);;
            $table->timestamps();
        });
    }}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('name_ref');
    }
}
