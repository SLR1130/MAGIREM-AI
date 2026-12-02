<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\EmotionalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentHeaderNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_student_pages_render_the_shared_header_without_the_legacy_sidebar(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        foreach ([
            'student.journal',
            'student.appointments',
            'student.coping-toolkit',
            'student.resources',
            'student.community',
        ] as $route) {
            $this->actingAs($student)->get(route($route))
                ->assertOk()
                ->assertSee('student-topbar', false)
                ->assertSee('class="student-mobile-dock"', false)
                ->assertSee('@view-transition', false)
                ->assertSee('mindcare-card-in', false)
                ->assertDontSee('id="appSidebar"', false);
        }
    }

    public function test_counselor_chat_uses_a_full_mobile_workspace_without_the_bottom_dock(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get(route('student.counselor-chat'))
            ->assertOk()
            ->assertSee('body.student-header-layout:has(.cc-page) .student-mobile-dock', false)
            ->assertSee('display: none !important;', false)
            ->assertSee('height: calc(100dvh - 84px);', false)
            ->assertSee('flex: 1 1 auto;', false);
    }

    public function test_insights_retains_the_legacy_student_sidebar(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get(route('student.insights'))
            ->assertOk()
            ->assertSee('id="appSidebar"', false)
            ->assertSee('student-insights-mobile-dock', false)
            ->assertSee('id="studentInsightsExploreTrigger"', false)
            ->assertSee('id="studentInsightsExploreSheet"', false)
            ->assertSee('@media (max-width: 990px)', false)
            ->assertSee('body.app-layout:has(.student-insights-mobile-dock) .app-sidebar', false)
            ->assertSee('body.app-layout:has(.student-insights-mobile-dock) #sidebarOverlay', false)
            ->assertSee('body.app-layout:has(.student-insights-mobile-dock) .app-header .header-mobile-menu', false)
            ->assertDontSee('student-topbar', false);
    }

    public function test_mobile_bottom_navigation_covers_student_pages_without_replacing_the_insights_sidebar(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        foreach ([
            'student.journal',
            'student.appointments',
            'student.insights',
            'student.coping-toolkit',
            'student.resources',
        ] as $route) {
            $response = $this->actingAs($student)->get(route($route));
            $response->assertOk()->assertSee('student-mobile-dock', false);

            if ($route === 'student.insights') {
                $response->assertSee('id="appSidebar"', false)
                    ->assertSee('id="studentInsightsExploreTrigger"', false)
                    ->assertSee(route('student.journal'), false)
                    ->assertSee(route('student.coping-toolkit'), false)
                    ->assertSee(route('student.resources'), false);
            }
        }
    }

    public function test_ai_chat_uses_its_own_workspace_with_history_drawer_and_back_link(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get(route('student.ai-chat'))
            ->assertOk()
            ->assertSee('chat-wrapper msc-chat', false)
            ->assertSee('ai-back-link', false)
            ->assertSee('Open conversation history')
            ->assertSee('MAGI')
            ->assertSee('Private reflection, not emergency support.')
            ->assertSee('@view-transition', false)
            ->assertSee('mindcare-card-out', false)
            ->assertDontSee('student-topbar', false)
            ->assertDontSee('id="appSidebar"', false);
    }

    public function test_student_home_uses_the_shared_header_without_a_sidebar(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get(route('home'))
            ->assertOk()
            ->assertSee('student-topbar', false)
            ->assertSee('class="student-mobile-dock"', false)
            ->assertDontSee('id="appSidebar"', false)
            ->assertDontSee('<nav class="home-nav"', false)
            ->assertSee('.msc-home-page--student .msc-home-stage { padding-top: 16px; }', false)
            ->assertSee('.msc-home-page--student .msc-home-copy__rotating { min-height: 180px; }', false)
            ->assertSee('AI Companion');
    }

    public function test_student_home_uses_the_matching_calendar_icon_for_the_next_session(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor', 'name' => 'Counselor Rivera']);
        Appointment::create([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'appointment_date' => now()->addDays(3),
            'time_slot' => '10:00 AM',
            'category' => 'personal',
            'status' => 'confirmed',
        ]);

        $this->actingAs($student)->get(route('home'))
            ->assertOk()
            ->assertSee('Your next confirmed session')
            ->assertSee('msc-home-appointment-note__icon" aria-hidden="true"><svg width="20" height="20"', false)
            ->assertSee('Counselor Rivera')
            ->assertDontSee('&#128197;', false);
    }
    public function test_journal_is_grouped_under_explore_to_keep_the_primary_navigation_compact(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get(route('student.appointments'))
            ->assertOk()
            ->assertSee('AI Companion')
            ->assertSee('Appointments')
            ->assertSee('class="msa-message-fab"', false)
            ->assertSee('aria-label="Message a counselor"', false)
            ->assertSee(route('student.counselor-chat'), false)
            ->assertSee('z-index:1060;', false)
            ->assertSee('background:#103f32;', false)
            ->assertSee('background:#236b55;', false)
            ->assertSee('width:48px;', false)
            ->assertSee('height:48px;', false)
            ->assertSee('width:46px;height:46px', false)
            ->assertSee('Community')
            ->assertSee('Explore')
            ->assertSee(route('student.journal'), false)
            ->assertSee('<span>Notes</span>', false)
            ->assertDontSee('<span class="nav-label">Journal</span>', false)
            ->assertDontSee('<span class="dock-text">Journal</span>', false)
            ->assertSee('Insights')
            ->assertSee('Coping Toolkit')
            ->assertSee('Wellness Resources')
            ->assertSee('Write and revisit your notes')
            ->assertDontSee('data-secondary-nav', false)
            ->assertDontSee('>More ', false);
    }

    public function test_appointments_prioritizes_the_schedule_and_compact_empty_state(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get(route('student.appointments'))
            ->assertOk()
            ->assertSee('Manage your counseling sessions in one place.')
            ->assertSee('Find Counselor')
            ->assertSee('Upcoming appointments')
            ->assertSee('No upcoming appointments')
            ->assertSee('Support information')
            ->assertDontSee('A counseling session can be one part of your wellness routine.');
    }
    public function test_appointments_separates_upcoming_sessions_from_history(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $counselor = User::factory()->create(['role' => 'counselor', 'name' => 'Counselor Rivera']);

        Appointment::create([
            'student_id' => $student->id,
            'counselor_id' => $counselor->id,
            'appointment_date' => now()->addDays(3),
            'time_slot' => '10:00 AM',
            'category' => 'personal',
            'status' => 'confirmed',
        ]);
        Appointment::create([
            'student_id' => $student->id,
            'appointment_date' => now()->addDay(),
            'category' => 'academic',
            'status' => 'pending',
        ]);

        $this->actingAs($student)->get(route('student.appointments'))
            ->assertOk()
            ->assertSee('Counselor Rivera')
            ->assertSee('Confirmed sessions are shown here first.')
            ->assertSee('Appointment history')
            ->assertSee('Pending')
            ->assertSee('Counselor request');
    }
    public function test_journal_is_now_a_simple_notes_workspace(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->get(route('student.journal'))
            ->assertOk()
            ->assertSee('My notes')
            ->assertSee('New page')
            ->assertSee('Notebook cover')
            ->assertSee('name="content"', false)
            ->assertSee(route('student.journal.notes.store'), false)
            ->assertSee('Choose from previous records')
            ->assertDontSee('name="journal_origin"', false)
            ->assertDontSee('Emotion distribution');
    }
    public function test_previous_records_are_not_automatically_shown_as_notes(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'A previous private record',
            'detected_emotion' => 'neutral',
        ]);

        $this->actingAs($student)->get(route('student.journal'))
            ->assertOk()->assertDontSee('A previous private record');
        $this->get(route('student.journal.previous'))
            ->assertOk()->assertSee('A previous private record');
    }

    public function test_stale_journal_form_returns_draft_to_notes(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->post(route('student.store-entry'), [
            'journal_origin' => '1',
            'entry_text' => 'My draft',
            'entry_title' => 'Draft',
        ])->assertRedirect(route('student.journal'))
            ->assertSessionHas('_old_input.content', 'My draft');
        $this->assertDatabaseMissing('emotional_entries', [
            'user_id' => $student->id,
            'entry_text' => 'My draft',
        ]);
    }
    public function test_student_can_update_an_owned_journal_entry_without_new_ai_analysis(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $entry = EmotionalEntry::create([
            'user_id' => $student->id,
            'entry_text' => 'Original reflection',
            'detected_emotion' => 'neutral',
            'confidence_score' => 70,
            'ai_response' => 'Existing response remains unchanged',
            'conversation_context' => ['title' => 'Before', 'mood_hint' => 'neutral'],
            'is_anonymous' => true,
        ]);

        $this->actingAs($student)
            ->put(route('student.journal.update', $entry), [
                'entry_text' => 'Updated reflection',
                'entry_title' => 'After',
            ])
            ->assertRedirect(route('student.journal'));

        $entry->refresh();
        $this->assertSame('Updated reflection', $entry->entry_text);
        $this->assertSame('After', $entry->conversation_context['title']);
        $this->assertSame('neutral', $entry->conversation_context['mood_hint']);
        $this->assertSame('Existing response remains unchanged', $entry->ai_response);
    }

    public function test_student_cannot_update_another_students_journal_entry(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $otherStudent = User::factory()->create(['role' => 'student']);
        $entry = EmotionalEntry::create([
            'user_id' => $owner->id,
            'entry_text' => 'Private reflection',
            'detected_emotion' => 'neutral',
            'confidence_score' => 70,
            'is_anonymous' => true,
        ]);

        $this->actingAs($otherStudent)
            ->put(route('student.journal.update', $entry), ['entry_text' => 'Attempted access'])
            ->assertNotFound();

        $this->assertSame('Private reflection', $entry->fresh()->entry_text);
    }
}
