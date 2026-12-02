<?php

namespace Tests\Feature;

use App\Models\AIConversationSession;
use App\Models\User;
use App\Services\ConversationContextService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ConversationContextWriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_digest_refresh_does_not_issue_a_redundant_update(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $session = AIConversationSession::create(['user_id' => $student->id, 'session_metadata' => []]);
        DB::enableQueryLog();
        Event::fake(['eloquent.saving: '.AIConversationSession::class]);
        app(ConversationContextService::class)->refreshSessionDigest($session, $student->id);
        Event::assertNotDispatched('eloquent.saving: '.AIConversationSession::class);
        $updates = collect(DB::getQueryLog())->filter(fn ($query) => str_starts_with(strtolower($query['query']), 'update'));
        DB::disableQueryLog();
        $this->assertCount(0, $updates);
    }

    public function test_stale_digest_is_still_cleared_without_losing_other_metadata(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $session = AIConversationSession::create(['user_id' => $student->id, 'session_metadata' => [
            'continuity_digest' => 'Synthetic old context', 'continuity_digest_updated_at' => '2026-01-01',
            'continuity_digest_entry_count' => 1, 'unrelated' => 'preserve',
        ]]);
        app(ConversationContextService::class)->refreshSessionDigest($session, $student->id);
        $this->assertSame(['unrelated' => 'preserve'], $session->fresh()->session_metadata);
    }
}
