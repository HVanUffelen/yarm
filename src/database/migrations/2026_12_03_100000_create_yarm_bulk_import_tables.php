<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('yarm_bulk_import_runs', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->string('source',80);
            $t->string('status',32)->default('queued'); $t->string('source_path');
            $t->string('source_sha256',64)->nullable(); $t->string('policy_sha256',64);
            $t->unsignedInteger('total')->default(0); $t->timestamp('staged_at')->nullable();
            $t->text('error')->nullable(); $t->string('lease_token',36)->nullable();
            $t->timestamp('lease_until')->nullable(); $t->json('actions')->nullable(); $t->timestamps();
        });
        Schema::create('yarm_bulk_import_items', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('run_id'); $t->unsignedInteger('position');
            $t->string('source_id',190); $t->string('sha256',64); $t->longText('xml');
            $t->string('status',24)->default('pending'); $t->unsignedInteger('attempts')->default(0);
            $t->unsignedBigInteger('ref_id')->nullable(); $t->text('message')->nullable(); $t->timestamps();
            $t->unique(['run_id','position']); $t->unique(['run_id','source_id']);
            $t->index(['run_id','status','position']);
        });
        Schema::create('yarm_bulk_import_links', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('run_id'); $t->unsignedInteger('position');
            $t->string('kind',8); $t->string('hash',64);
            $t->unique(['run_id','position','kind','hash'],'yarm_bulk_link_unique');
            $t->index(['run_id','kind','hash'],'yarm_bulk_link_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yarm_bulk_import_links');
        Schema::dropIfExists('yarm_bulk_import_items');
        Schema::dropIfExists('yarm_bulk_import_runs');
    }
};
