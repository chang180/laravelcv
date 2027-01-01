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
        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->longText('vacancy');
            $table->longText('entries');
            $table->longText('assessment')->nullable();
            $table->text('contact')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamp('thanks_due_at')->nullable()->index();
            $table->timestamp('thanked_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('interview_mode')->default('vacancy-first');
            $table->unsignedTinyInteger('thanks_after_days')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['interview_mode', 'thanks_after_days']);
        });

        Schema::dropIfExists('interviews');
    }
};
