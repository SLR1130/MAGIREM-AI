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
            if (! Schema::hasColumn('emotional_entries', 'goemotions_labels')) {
                $table->json('goemotions_labels')->nullable();
            }
            if (! Schema::hasColumn('emotional_entries', 'goemotions_scores')) {
                $table->json('goemotions_scores')->nullable();
            }
            if (! Schema::hasColumn('emotional_entries', 'goemotions_model_version')) {
                $table->string('goemotions_model_version', 80)->nullable();
            }
            if (! Schema::hasColumn('emotional_entries', 'goemotions_status')) {
                $table->string('goemotions_status', 24)->nullable()->index();
            }
            if (! Schema::hasColumn('emotional_entries', 'goemotions_inference_ms')) {
                $table->decimal('goemotions_inference_ms', 10, 2)->nullable();
            }
            if (! Schema::hasColumn('emotional_entries', 'hybrid_emotion_primary')) {
                $table->string('hybrid_emotion_primary', 80)->nullable()->index();
            }
            if (! Schema::hasColumn('emotional_entries', 'hybrid_emotion_secondary')) {
                $table->json('hybrid_emotion_secondary')->nullable();
            }
            if (! Schema::hasColumn('emotional_entries', 'hybrid_emotion_source')) {
                $table->string('hybrid_emotion_source', 40)->nullable()->index();
            }
            if (! Schema::hasColumn('emotional_entries', 'hybrid_emotion_disagreement')) {
                $table->boolean('hybrid_emotion_disagreement')->default(false);
            }
            if (! Schema::hasColumn('emotional_entries', 'hybrid_emotion_classified_at')) {
                $table->timestamp('hybrid_emotion_classified_at')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('emotional_entries')) {
            return;
        }

        foreach (['goemotions_status', 'hybrid_emotion_primary', 'hybrid_emotion_source', 'hybrid_emotion_classified_at'] as $column) {
            $index = 'emotional_entries_'.$column.'_index';
            if (Schema::hasIndex('emotional_entries', $index)) {
                Schema::table('emotional_entries', fn (Blueprint $table) => $table->dropIndex($index));
            }
        }

        Schema::table('emotional_entries', function (Blueprint $table): void {
            foreach ([
                'goemotions_labels',
                'goemotions_scores',
                'goemotions_model_version',
                'goemotions_status',
                'goemotions_inference_ms',
                'hybrid_emotion_primary',
                'hybrid_emotion_secondary',
                'hybrid_emotion_source',
                'hybrid_emotion_disagreement',
                'hybrid_emotion_classified_at',
            ] as $column) {
                if (Schema::hasColumn('emotional_entries', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
