<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'professional_profile')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->json('professional_profile')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Deliberately keep this additive profile data during application rollback.
    }
};
