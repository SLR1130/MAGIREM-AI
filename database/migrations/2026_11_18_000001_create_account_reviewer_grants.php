<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_reviewer_grants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::create('account_reviewer_grant_audits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            // Null is reserved for the explicitly authorized initial deployment
            // bootstrap; interactive grants always record the signed-in actor.
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 16);
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_reviewer_grant_audits');
        Schema::dropIfExists('account_reviewer_grants');
    }
};
