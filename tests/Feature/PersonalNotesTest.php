<?php

namespace Tests\Feature;

use App\Models\EmotionalEntry;
use App\Models\PersonalNote;
use App\Models\User;
use App\Services\EmotionDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalNotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_can_create_search_edit_and_delete_notes_without_ai_or_changing_old_records(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $original = EmotionalEntry::create(['user_id' => $student->id, 'entry_text' => 'Older record', 'detected_emotion' => 'neutral']);
        $this->mock(EmotionDetectionService::class)->shouldNotReceive('detectEmotion');

        $this->actingAs($student)->post(route('student.journal.notes.store'), ['title' => 'Shopping', 'content' => 'Buy bread'])
            ->assertRedirect(route('student.journal'));
        $note = PersonalNote::where('user_id', $student->id)->firstOrFail();
        $this->get(route('student.journal', ['q' => 'bread']))->assertOk()->assertSee('Shopping')->assertSee('Buy bread');
        $this->get(route('student.journal', ['q' => 'missing']))->assertOk()->assertDontSee('Buy bread');
        $this->get(route('student.journal', ['edit' => $note->id]))->assertOk()->assertSee('Edit note');
        $this->put(route('student.journal.notes.update', $note), ['title' => 'Updated', 'content' => 'Buy tea'])->assertRedirect(route('student.journal'));
        $this->assertDatabaseHas('personal_notes', ['id' => $note->id, 'title' => 'Updated', 'content' => 'Buy tea']);
        $this->delete(route('student.journal.notes.destroy', $note))->assertRedirect(route('student.journal'));
        $this->assertDatabaseMissing('personal_notes', ['id' => $note->id]);
        $this->assertDatabaseHas('emotional_entries', ['id' => $original->id, 'entry_text' => 'Older record']);
        $this->assertSame(1, EmotionalEntry::count());
    }

    public function test_notes_and_previous_records_are_scoped_to_the_owner(): void
    {
        $owner = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $note = PersonalNote::create(['user_id' => $owner->id, 'title' => 'Private note', 'content' => 'Owner content']);
        $entry = EmotionalEntry::create(['user_id' => $owner->id, 'entry_text' => 'Owner old record', 'detected_emotion' => 'neutral']);

        $this->actingAs($other)->get(route('student.journal'))->assertOk()->assertDontSee('Owner content');
        $this->get(route('student.journal.previous'))->assertOk()->assertDontSee('Owner old record');
        $this->get(route('student.journal', ['edit' => $note->id]))->assertNotFound();
        $this->put(route('student.journal.notes.update', $note), ['content' => 'Tampered'])->assertNotFound();
        $this->delete(route('student.journal.notes.destroy', $note))->assertNotFound();
        $this->post(route('student.journal.previous.copy', $entry))->assertNotFound();
        $this->assertDatabaseHas('personal_notes', ['id' => $note->id, 'content' => 'Owner content']);
    }

    public function test_previous_record_is_copied_only_after_student_chooses_it_and_original_remains_unchanged(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $entry = EmotionalEntry::create(['user_id' => $student->id, 'entry_text' => 'Selected old text', 'detected_emotion' => 'neutral', 'conversation_context' => ['title' => 'Old title']]);
        $this->actingAs($student)->get(route('student.journal.previous'))->assertOk()->assertSee('Selected old text');
        $this->assertSame(0, PersonalNote::count());
        $this->post(route('student.journal.previous.copy', $entry))->assertRedirect(route('student.journal.previous'));
        $this->post(route('student.journal.previous.copy', $entry))->assertRedirect(route('student.journal.previous'));
        $this->assertSame(1, PersonalNote::count());
        $this->assertDatabaseHas('personal_notes', ['user_id' => $student->id, 'source_entry_id' => $entry->id, 'title' => 'Old title', 'content' => 'Selected old text']);
        $this->assertDatabaseHas('emotional_entries', ['id' => $entry->id, 'entry_text' => 'Selected old text']);
    }

    public function test_stale_journal_form_keeps_draft_without_running_old_ai_flow(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $this->mock(EmotionDetectionService::class)->shouldNotReceive('detectEmotion');
        $this->actingAs($student)->post(route('student.store-entry'), ['journal_origin' => '1', 'entry_title' => 'Draft', 'entry_text' => 'Not lost'])
            ->assertRedirect(route('student.journal'))->assertSessionHasErrors('content')
            ->assertSessionHas('_old_input.content', 'Not lost');
        $this->assertSame(0, EmotionalEntry::count());
        $this->assertSame(0, PersonalNote::count());
    }

    public function test_notes_validate_and_escape_content(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->post(route('student.journal.notes.store'), ['title' => 'Unfinished draft', 'content' => ''])
            ->assertSessionHasErrors('content')
            ->assertSessionHas('_old_input.title', 'Unfinished draft');
        $this->get(route('student.journal'))->assertOk()->assertSee('Unfinished draft');
        $this->post(route('student.journal.notes.store'), ['content' => '<script>alert(1)</script>'])->assertRedirect();
        $this->get(route('student.journal'))->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_book_preserves_page_order_and_can_navigate_across_batches(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $noteIds = [];
        for ($number = 1; $number <= 14; $number++) {
            $noteIds[] = PersonalNote::create([
                'user_id' => $student->id,
                'title' => sprintf('Page %02d', $number),
                'content' => 'Example '.$number,
            ])->id;
        }
        PersonalNote::create(['user_id' => $other->id, 'title' => 'Other student page', 'content' => 'Private']);

        $this->actingAs($student);
        $first = $this->get(route('student.journal', ['page' => 1]))
            ->assertOk()
            ->assertSeeInOrder(['Page 01', 'Page 02', 'Page 11', 'Page 12'])
            ->assertDontSee('Page 13')
            ->assertDontSee('Other student page')
            ->assertSee('data-notes-offset="0"', false)
            ->assertSee('data-notes-total="14"', false)
            ->assertSee('data-next-url=', false);
        $this->assertSame(array_slice($noteIds, 0, 12), $first->viewData('notes')->pluck('id')->all());

        $last = $this->get(route('student.journal', ['page' => 2]))
            ->assertOk()
            ->assertSeeInOrder(['Page 13', 'Page 14'])
            ->assertDontSee('Page 01')
            ->assertDontSee('Other student page')
            ->assertSee('data-notes-offset="12"', false)
            ->assertSee('data-notes-total="14"', false)
            ->assertSee('data-prev-url=', false)
            ->assertSee('data-notes-prev', false)
            ->assertSee('data-notes-next', false);
        $this->assertSame(array_slice($noteIds, 12), $last->viewData('notes')->pluck('id')->all());

        // The default opens the end of the notebook, ready to continue writing.
        $default = $this->get(route('student.journal'))->assertOk();
        $this->assertSame(array_slice($noteIds, 12), $default->viewData('notes')->pluck('id')->all());

        // Editing an earlier page must not move it to the end of the notebook.
        $this->put(route('student.journal.notes.update', $noteIds[0]), ['title' => 'Page 01 edited', 'content' => 'Updated text'])
            ->assertRedirect(route('student.journal'));
        $afterEdit = $this->get(route('student.journal', ['page' => 1]))->assertOk()
            ->assertSeeInOrder(['Page 01 edited', 'Page 02', 'Page 12']);
        $this->assertSame(array_slice($noteIds, 0, 12), $afterEdit->viewData('notes')->pluck('id')->all());
        $this->assertDatabaseHas('personal_notes', ['id' => $noteIds[0], 'content' => 'Updated text']);
        $this->assertSame(14, PersonalNote::where('user_id', $student->id)->count());
    }

    public function test_saving_multiple_notes_opens_the_saved_page_and_keeps_previous_pages(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $original = EmotionalEntry::create(['user_id' => $student->id, 'entry_text' => 'Original record', 'detected_emotion' => 'neutral']);
        $this->mock(EmotionDetectionService::class)->shouldNotReceive('detectEmotion');

        $this->actingAs($student)->post(route('student.journal.notes.store'), ['title' => 'First page', 'content' => 'First words'])
            ->assertRedirect(route('student.journal'));
        $first = PersonalNote::where('user_id', $student->id)->firstOrFail();

        $response = $this->post(route('student.journal.notes.store'), ['title' => 'Second page', 'content' => 'Second words'])
            ->assertRedirect(route('student.journal'));
        $second = PersonalNote::where('user_id', $student->id)->where('title', 'Second page')->firstOrFail();
        $response->assertSessionHas('open_note_id', $second->id);

        $this->get(route('student.journal'))
            ->assertOk()
            ->assertSeeInOrder(['First page', 'Second page'])
            ->assertSeeInOrder(['Second page', 'aria-label="New blank page"'], false)
            ->assertSee('data-notes-start="2"', false)
            ->assertSee('data-notes-book', false)
            ->assertSee('name="content"', false);
        $this->assertDatabaseHas('personal_notes', ['id' => $first->id, 'content' => 'First words']);
        $this->assertDatabaseHas('personal_notes', ['id' => $second->id, 'content' => 'Second words']);
        $this->assertDatabaseHas('emotional_entries', ['id' => $original->id, 'entry_text' => 'Original record']);
        $this->assertSame(2, PersonalNote::where('user_id', $student->id)->count());
    }

    public function test_editing_an_earlier_page_preserves_its_position_and_returns_to_it(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $notes = collect();
        for ($number = 1; $number <= 14; $number++) {
            $notes->push(PersonalNote::create([
                'user_id' => $student->id,
                'title' => sprintf('Notebook page %02d', $number),
                'content' => 'Original words '.$number,
            ]));
        }
        $first = $notes->first();

        $this->actingAs($student)->get(route('student.journal', ['edit' => $first->id, 'page' => 1]))
            ->assertOk()
            ->assertSee('data-notes-start="1"', false)
            ->assertSee('data-notes-number="1" aria-label="Edit note"', false)
            ->assertSee('name="return_page" value="1"', false)
            ->assertSee('Original words 1')
            ->assertSeeInOrder(['aria-label="Edit note"', 'Notebook page 02'], false)
            ->assertDontSee('aria-label="Note page 1"', false);

        $this->put(route('student.journal.notes.update', $first), [
            'title' => 'Notebook page 01 revised',
            'content' => 'Revised words',
            'return_page' => 1,
        ])->assertRedirect(route('student.journal', ['page' => 1]))
            ->assertSessionHas('open_note_id', $first->id);

        $response = $this->get(route('student.journal', ['page' => 1]))
            ->assertOk()
            ->assertSee('data-notes-start="1"', false)
            ->assertSee('data-notes-number="1" aria-label="Note page 1"', false)
            ->assertSeeInOrder(['Notebook page 01 revised', 'Notebook page 02', 'Notebook page 12']);
        $this->assertSame($notes->take(12)->pluck('id')->all(), $response->viewData('notes')->pluck('id')->all());
        $this->assertSame(14, PersonalNote::where('user_id', $student->id)->count());
        $this->assertDatabaseHas('personal_notes', ['id' => $first->id, 'content' => 'Revised words']);

        $this->actingAs($other)->get(route('student.journal', ['edit' => $first->id, 'page' => 1]))->assertNotFound();
        $this->put(route('student.journal.notes.update', $first), ['content' => 'Tampered', 'return_page' => 1])->assertNotFound();
        $this->assertDatabaseHas('personal_notes', ['id' => $first->id, 'content' => 'Revised words']);
    }
}
