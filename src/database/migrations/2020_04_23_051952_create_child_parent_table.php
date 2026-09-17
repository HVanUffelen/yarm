<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateChildParentTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {if(!Schema::hasTable('child_parent')) {
        Schema::create('child_parent', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('child_tr_id')->default(0)->unsigned();
            $table->bigInteger('child_pub_id')->default(0)->unsigned();
            $table->bigInteger('child_adapt_id')->default(0)->unsigned();
            $table->bigInteger('parent_id')->default(0)->unsigned();
            $table->timestamps();
            $table->index('parent_id');
            $table->index('child_tr_id');
            $table->index('child_pub_id');
            $table->index('child_adapt_id');
        });
    }}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('child_parent');
    }
}
