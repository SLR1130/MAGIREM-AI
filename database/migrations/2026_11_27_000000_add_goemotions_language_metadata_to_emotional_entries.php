<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('emotional_entries')) {
            return;
        }

        Schema::table('emotional_entries', function (Blueprint $table): void {
            $table->string('goemotions_input_language', 24)->nullable();
            $table->string('goemotions_language_compatibility', 32)->nullable()->index();
            $table->string('base_emotion_label', 24)->nullable()->index();
            $table->string('base_emotion_source', 40)->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('emotional_entries')) {
            return;
        }

        Schema::table('emotional_entries', function (Blueprint $table): void {
            $table->dropIndex(['goemotions_language_compatibility']);
            $table->dropIndex(['base_emotion_label']);
            $table->dropColumn(['goemotions_input_language', 'goemotions_language_compatibility', 'base_emotion_label', 'base_emotion_source']);
        });
    }
};
