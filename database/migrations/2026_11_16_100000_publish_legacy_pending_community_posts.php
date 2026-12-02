<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('community_messages')
            ->where('is_approved', false)
            ->where(function ($query): void {
                $query->where('moderation_status', 'pending')
                    ->orWhereNull('moderation_status');
            })
            ->orderBy('id')
            ->chunkById(500, function ($posts): void {
                $timestamp = now();
                $auditRows = [];

                foreach ($posts as $post) {
                    $auditRows[] = [
                        'community_message_id' => $post->id,
                        'actor_user_id' => null,
                        'moderator_id' => null,
                        'action' => 'instant_publish',
                        'from_status' => $post->moderation_status,
                        'to_status' => 'approved',
                        'from_pinned' => (bool) $post->is_pinned,
                        'to_pinned' => (bool) $post->is_pinned,
                        'notes' => 'Routine pre-publication approval was removed; this post was published automatically.',
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }

                DB::table('community_messages')
                    ->whereIn('id', collect($posts)->pluck('id'))
                    ->update([
                        'is_approved' => true,
                        'moderation_status' => 'approved',
                        'moderation_notes' => null,
                        'approved_at' => $timestamp,
                        'moderated_at' => null,
                        'moderated_by' => null,
                        'updated_at' => $timestamp,
                    ]);

                DB::table('community_moderation_audits')->insert($auditRows);
            });
    }

    public function down(): void
    {
        // Published posts may already have reactions or later moderation history;
        // intentionally do not hide them again during rollback.
    }
};
