<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('privacy_settings')) {
            Schema::table('privacy_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('privacy_settings', 'share_emotion_data_consented_at')) {
                    $table->timestamp('share_emotion_data_consented_at')->nullable();
                }
                if (! Schema::hasColumn('privacy_settings', 'auto_journal_entry_consented_at')) {
                    $table->timestamp('auto_journal_entry_consented_at')->nullable();
                }
            });

            if (Schema::hasColumn('privacy_settings', 'auto_journal_entry')) {
                Schema::table('privacy_settings', function (Blueprint $table): void {
                    $table->boolean('auto_journal_entry')->default(false)->change();
                });
            }
        }

        if (! Schema::hasTable('privacy_consent_events')) {
            Schema::create('privacy_consent_events', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('permission', 64);
                $table->boolean('granted');
                $table->string('policy_version', 64)->nullable();
                $table->string('source', 64);
                $table->timestamp('recorded_at');
                $table->index(['user_id', 'permission', 'recorded_at'], 'privacy_consent_event_lookup');
            });
        }
    }

    public function down(): void
    {
        // Consent evidence is append-only and must survive an application rollback.
    }
};
