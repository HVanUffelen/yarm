<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('yarm_import_runs')) {
            return;
        }

        Schema::create('yarm_import_runs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('type', 80)->default('yarm')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('status', 40)->default('queued')->index();
            $table->string('datasource')->nullable();
            $table->string('source')->nullable();
            $table->string('source_format', 80)->nullable();
            $table->string('only')->nullable();
            $table->longText('input');
            $table->longText('payload')->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('processed')->default(0);
            $table->unsignedInteger('imported')->default(0);
            $table->unsignedInteger('updated')->default(0);
            $table->unsignedInteger('skipped')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->unsignedBigInteger('last_ref_id')->nullable();
            $table->longText('skipped_records')->nullable();
            $table->string('skipped_records_format', 40)->nullable();
            $table->longText('failed_records')->nullable();
            $table->text('message')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yarm_import_runs');
    }
};
