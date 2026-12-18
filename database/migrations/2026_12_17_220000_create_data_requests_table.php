<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_requests')) {
            return;
        }

        Schema::create('data_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 32)->unique();
            $table->string('type', 32)->default('request'); // request | correction | release_notify
            $table->string('dataset_slug', 255)->nullable()->index();
            $table->string('release_item_id', 120)->nullable()->index();
            $table->string('subject', 255);
            $table->string('requester_name', 150);
            $table->string('requester_email', 190);
            $table->string('organization', 200)->nullable();
            $table->text('description');
            $table->string('status', 32)->default('open')->index(); // open | in_review | resolved | rejected
            $table->text('admin_note')->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_requests');
    }
};
