<?php

namespace App\Livewire\Resume\Portfolio;

use App\Models\Project;
use App\Models\User;
use App\Support\CareerDocument;
use App\Support\CareerLabels;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ProjectForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $projectId = null;

    public string $title = '';

    public string $summary = '';

    public string $description = '';

    public string $role = '';

    /** One highlight per line. */
    public string $highlights = '';

    public string $category = '';

    public string $technologies = '';

    public string $tags = '';

    public string $url = '';

    public string $github_url = '';

    public string $media_type = '';

    public string $media_url = '';

    public string $completion_date = '';

    public bool $is_featured = false;

    public bool $is_published = true;

    /** @var TemporaryUploadedFile|null */
    public $thumbnail = null;

    public ?string $existingThumbnail = null;

    public bool $removeThumbnail = false;

    #[On('openProjectForm')]
    public function open(?int $projectId = null): void
    {
        $this->reset();
        $this->resetErrorBag();

        if ($projectId !== null) {
            $project = $this->user()->projects()->findOrFail($projectId);
            $this->projectId = $project->id;
            $this->existingThumbnail = $project->getThumbnailUrl();
            $this->fill([
                ...array_map(strval(...), $project->only(['title', 'summary', 'description', 'role', 'category', 'url', 'github_url', 'media_type', 'media_url'])),
                'highlights' => implode("\n", $project->highlights ?? []),
                'technologies' => implode('、', $project->technologies ?? []),
                'tags' => implode('、', $project->tags ?? []),
                'completion_date' => (string) $project->getFormattedCompletionDate(),
                'is_featured' => $project->is_featured,
                'is_published' => $project->is_published,
            ]);
        }

        Flux::modal('project-form')->show();
    }

    public function updatedThumbnail(): void
    {
        $this->validateThumbnail();
        $this->removeThumbnail = false;
    }

    public function clearThumbnail(): void
    {
        $this->thumbnail = null;
        $this->existingThumbnail = null;
        $this->removeThumbnail = true;
    }

    public function saveProject(): void
    {
        $this->resetErrorBag();
        $this->validateThumbnail();
        $this->validate(['media_url' => 'required_with:media_type'], ['media_url.required_with' => '選擇媒體類型後，請填寫媒體網址。'], CareerLabels::FIELDS);

        $document = CareerDocument::fromUser($this->user());
        $isNew = $this->projectId === null;
        $documentId = $document->saveProject([
            ...$this->only(['title', 'summary', 'description', 'role', 'category', 'url', 'github_url', 'media_type', 'completion_date', 'is_featured', 'is_published']),
            'id' => $isNew ? null : (string) $this->projectId,
            'media_url' => $this->media_type === '' ? '' : $this->media_url,
            'highlights' => preg_split('/\R/u', $this->highlights) ?: [],
            'technologies' => CareerDocument::splitList($this->technologies),
            'tags' => CareerDocument::splitList($this->tags),
        ]);
        $index = array_search($documentId, array_column($document->toArray()['projects'], 'id'), true);
        $document->save('projects.updated');
        $this->saveThumbnail($this->user()->projects()->findOrFail((int) $document->toArray()['projects'][$index]['id']));

        $this->dispatch('projectSaved');
        Flux::modal('project-form')->close();
        Flux::toast($isNew ? '作品已新增' : '作品已儲存', variant: 'success');
        $this->reset();
    }

    public function render(): View
    {
        return view('livewire.resume.portfolio.project-form');
    }

    private function validateThumbnail(): void
    {
        $this->validate(
            ['thumbnail' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'],
            ['thumbnail.*' => '請選擇 2 MB 以內的 JPG、PNG 或 WebP 圖片。'],
        );
    }

    private function saveThumbnail(Project $project): void
    {
        if ($this->thumbnail === null && ! $this->removeThumbnail) {
            return;
        }

        $previous = $project->thumbnail;
        $project->update(['thumbnail' => $this->thumbnail?->store('thumbnails', 'public')]);
        $this->user()->resume->refreshLatestVersion();

        if ($previous) {
            Storage::disk('public')->delete($previous);
        }
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
