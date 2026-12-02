<?php

namespace Tests\Feature;

use App\Models\EmotionalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HybridMigrationReadinessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        // Exercise the hybrid migration, not unrelated legacy down() methods.
        $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);
        RefreshDatabaseState::$migrated = false;
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_additive_upgrade_and_schema_roundtrip_preserve_legacy_records(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $entry = EmotionalEntry::create(['user_id' => $user->id, 'entry_text' => 'Synthetic historical record.',
            'ai_response' => 'Synthetic historical response.', 'detected_emotion' => 'joy', 'confidence_score' => 75]);
        $migration = require database_path('migrations/2026_11_25_000000_add_goemotions_hybrid_metadata_to_emotional_entries.php');
        $migration->down();
        $this->assertDatabaseHas('emotional_entries', ['id' => $entry->id, 'entry_text' => 'Synthetic historical record.', 'detected_emotion' => 'joy']);
        $migration->up();
        $migration->up();
        $this->assertSame('Synthetic historical response.', $entry->fresh()->ai_response);
        $this->assertNull($entry->fresh()->goemotions_status);
        config(['services.mindcare_ml.goemotions.enabled' => false, 'services.mindcare_ml.hybrid_emotion.enabled' => false]);
        $this->assertDatabaseCount('emotional_entries', 1);
    }

    public function test_disposable_sqlite_backup_and_restore_preserve_record_count(): void
    {
        if (!class_exists(\SQLite3::class)) $this->markTestSkipped('PHP SQLite3 backup extension not installed');
        $user = User::factory()->create(['role' => 'student']);
        EmotionalEntry::create(['user_id' => $user->id, 'entry_text' => 'Synthetic backup probe.', 'detected_emotion' => 'neutral']);
        $backup = tempnam(sys_get_temp_dir(), 'magirem-backup-qa-');
        $restore = tempnam(sys_get_temp_dir(), 'magirem-restore-qa-');
        try {
            DB::statement("VACUUM INTO '".str_replace("'", "''", $backup)."'");
            $source = new \SQLite3($backup);
            $target = new \SQLite3($restore);
            $this->assertTrue($source->backup($target));
            $this->assertSame(1, $target->querySingle('SELECT COUNT(*) FROM emotional_entries'));
            $target->close();
            $source->close();
        } finally {
            if (is_file($backup)) unlink($backup);
            if (is_file($restore)) unlink($restore);
        }
    }
}
