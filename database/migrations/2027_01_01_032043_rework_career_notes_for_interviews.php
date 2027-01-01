<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Every note can now be told to interviewers. Notes kept private until now were saved under another promise.
        if (DB::table('career_notes')->where('can_be_told', false)->exists()) {
            throw new RuntimeException('career_notes has private notes. Ask their owners before running this migration.');
        }

        Schema::table('career_notes', function (Blueprint $table) {
            $table->dropColumn('can_be_told');
            $table->string('topic', 40)->nullable()->after('user_id');
            $table->unique(['user_id', 'topic']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('ai_edits_notes')->default(true);
        });

        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->longText('memory_draft')->nullable()->after('draft');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_conversations', function (Blueprint $table) {
            $table->dropColumn('memory_draft');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ai_edits_notes');
        });

        Schema::table('career_notes', function (Blueprint $table) {
            $table->index('user_id');
            $table->dropUnique(['user_id', 'topic']);
            $table->dropColumn('topic');
            $table->boolean('can_be_told')->default(true);
        });
    }
};
