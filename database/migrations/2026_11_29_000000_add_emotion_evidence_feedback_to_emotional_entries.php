<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emotional_entries', function (Blueprint $table): void {
            if (! Schema::hasColumn('emotional_entries', 'emotion_evidence_source')) {
                $table->string('emotion_evidence_source', 32)->nullable()->index();
            }
            if (! Schema::hasColumn('emotional_entries', 'student_emotion_feedback_status')) {
                $table->string('student_emotion_feedback_status', 24)->nullable()->index();
            }
            if (! Schema::hasColumn('emotional_entries', 'student_reported_emotion')) {
                $table->string('student_reported_emotion', 80)->nullable();
            }
            if (! Schema::hasColumn('emotional_entries', 'student_emotion_feedback_at')) {
                $table->timestamp('student_emotion_feedback_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('emotional_entries', function (Blueprint $table): void {
            $columns = array_filter([
                Schema::hasColumn('emotional_entries', 'emotion_evidence_source') ? 'emotion_evidence_source' : null,
                Schema::hasColumn('emotional_entries', 'student_emotion_feedback_status') ? 'student_emotion_feedback_status' : null,
                Schema::hasColumn('emotional_entries', 'student_reported_emotion') ? 'student_reported_emotion' : null,
                Schema::hasColumn('emotional_entries', 'student_emotion_feedback_at') ? 'student_emotion_feedback_at' : null,
            ]);
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
