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
        Schema::table('resumes', function (Blueprint $table) {
            $table->string('headline')->nullable()->after('title');
            $table->json('contact')->nullable()->after('summary');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('summary', 300)->nullable()->after('title');
            $table->string('role')->nullable()->after('description');
            $table->json('highlights')->nullable()->after('role');
            $table->boolean('is_published')->default(true)->after('is_featured');
        });

        DB::table('resumes')->whereNotNull('skills')->orderBy('id')->each(function (object $resume): void {
            $skills = json_decode((string) $resume->skills, true);

            if (! is_array($skills) || ! is_string($skills[0] ?? null)) {
                return;
            }

            DB::table('resumes')->where('id', $resume->id)->update([
                'skills' => json_encode([['name' => '', 'items' => $this->splitList($skills)]], JSON_UNESCAPED_UNICODE),
            ]);
        });

        DB::table('projects')->orderBy('id')->each(function (object $project): void {
            $changes = [];

            foreach (['technologies', 'tags'] as $column) {
                $values = json_decode((string) $project->{$column}, true);

                if (is_array($values) && $values !== []) {
                    $changes[$column] = json_encode($this->splitList($values), JSON_UNESCAPED_UNICODE);
                }
            }

            if ($changes !== []) {
                DB::table('projects')->where('id', $project->id)->update($changes);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('resumes')->whereNotNull('skills')->orderBy('id')->each(function (object $resume): void {
            $groups = json_decode((string) $resume->skills, true);

            if (is_array($groups) && is_array($groups[0] ?? null)) {
                DB::table('resumes')->where('id', $resume->id)->update([
                    'skills' => json_encode(array_merge(...array_column($groups, 'items')), JSON_UNESCAPED_UNICODE),
                ]);
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['summary', 'role', 'highlights', 'is_published']);
        });

        Schema::table('resumes', function (Blueprint $table) {
            $table->dropColumn(['headline', 'contact']);
        });
    }

    /**
     * Older entries were sometimes typed as one long string such as "PHP、Laravel、MySQL".
     *
     * @param  array<int, mixed>  $values
     * @return list<string>
     */
    private function splitList(array $values): array
    {
        $parts = preg_split('/\s*[、,，;；]\s*/u', implode('、', array_filter($values, 'is_string'))) ?: [];

        return array_values(array_unique(array_filter(array_map(trim(...), $parts), fn (string $part): bool => $part !== '')));
    }
};
