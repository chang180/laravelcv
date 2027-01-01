<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\CareerDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImportCareer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'career:import {user : 使用者 ID} {file : JSON 檔；只會變更檔案裡有的欄位} {--dry-run : 只列出變更，不寫入}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '從 JSON 檔更新履歷與作品集，並留下可還原的版本';

    /**
     * Execute the console command.
     *
     * Projects are matched by id, then by title, so the same file can be imported twice.
     * A project's "image" is a file next to the JSON file.
     */
    public function handle(): int
    {
        $user = User::findOrFail($this->argument('user'));
        $file = (string) $this->argument('file');
        $input = File::json($file, JSON_THROW_ON_ERROR);
        $document = CareerDocument::fromUser($user);
        $before = $document->toArray();

        try {
            $projects = $this->apply($document, $input);
        } catch (ValidationException $exception) {
            $this->error(implode(PHP_EOL, Arr::flatten($exception->errors())));

            return self::FAILURE;
        }

        foreach (CareerDocument::diff($before, $document->toArray()) as $change) {
            $this->line("{$change['section']}：{$change['title']}（".implode('、', array_column($change['fields'], 'label')).'）');
        }

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $document->save('imported');
        $ids = array_column($document->toArray()['projects'], 'id', 'title');

        foreach ($projects as $project) {
            if (isset($project['image'])) {
                $this->saveImage($user, (int) $ids[$project['title']], dirname($file).'/'.basename($project['image']));
            }
        }

        $user->resume->refreshLatestVersion();
        $this->info('已更新。');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<array<string, mixed>> The projects in the file.
     */
    private function apply(CareerDocument $document, array $input): array
    {
        $document->updateBasics($input);

        foreach (['skills' => 'setSkills', 'experience' => 'setExperience', 'education' => 'setEducation', 'certifications' => 'setCertifications', 'languages' => 'setLanguages'] as $section => $method) {
            if (isset($input[$section])) {
                $document->{$method}($input[$section]);
            }
        }

        $projects = $input['projects'] ?? [];

        foreach ($projects as $project) {
            $existing = collect($document->toArray()['projects']);
            $match = $existing->firstWhere('id', $project['id'] ?? '') ?? $existing->firstWhere('title', $project['title']);
            $ordered[] = $document->saveProject([...Arr::except($project, 'image'), 'id' => $match['id'] ?? null]);
        }

        if ($projects !== []) {
            $document->reorderProjects([...$ordered, ...array_diff(array_column($document->toArray()['projects'], 'id'), $ordered)]);
        }

        return $projects;
    }

    private function saveImage(User $user, int $projectId, string $image): void
    {
        $project = $user->projects()->findOrFail($projectId);
        $path = 'thumbnails/'.Str::slug(pathinfo($image, PATHINFO_FILENAME)).'-'.substr(md5_file($image), 0, 8).'.'.pathinfo($image, PATHINFO_EXTENSION);

        if ($project->thumbnail === $path) {
            return;
        }

        Storage::disk('public')->put($path, File::get($image));
        $project->update(['thumbnail' => $path]);
    }
}
