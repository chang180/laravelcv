<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('interview_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->text('token');
            $table->text('label')->nullable();
            $table->boolean('shows_answers')->default(true);
            $table->unsignedInteger('opens')->default(0);
            $table->unsignedInteger('ai_opens')->default(0);
            $table->string('last_ai_reader')->nullable();
            $table->timestamp('last_opened_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::table('interviews', function (Blueprint $table) {
            $table->foreignId('interview_link_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->boolean('is_by_agent')->default(false)->after('interview_link_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('interview_link_id');
            $table->dropColumn('is_by_agent');
        });

        Schema::dropIfExists('interview_links');
    }
};
