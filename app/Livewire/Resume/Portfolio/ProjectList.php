<?php

namespace App\Livewire\Resume\Portfolio;

use App\Models\Project;
use App\Models\User;
use App\Support\CareerDocument;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => '管理作品集'])]
class ProjectList extends Component
{
    public ?int $deletingId = null;

    /**
     * @param  array<int, int|string>  $projectIds
     */
    public function reorderProjects(array $projectIds): void
    {
        $document = CareerDocument::fromUser($this->user());
        $document->reorderProjects(array_map(strval(...), $projectIds));
        $document->save('projects.reordered');

        $this->dispatch('projectOrderSaved');
    }

    public function move(int $projectId, int $offset): void
    {
        $ids = $this->user()->projects()->inDisplayOrder()->pluck('id')->all();
        $from = array_search($projectId, $ids, true);
        $to = $from === false ? -1 : $from + $offset;

        if (isset($ids[$to])) {
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            $this->reorderProjects($ids);
        }
    }

    public function togglePublished(int $projectId): void
    {
        $project = $this->project($projectId);
        $document = CareerDocument::fromUser($this->user());
        $document->saveProject(['id' => (string) $project->id, 'is_published' => ! $project->is_published]);
        $document->save('projects.updated');

        Flux::toast($project->is_published ? '已從公開作品集隱藏' : '已公開顯示', variant: 'success');
    }

    public function confirmDelete(int $projectId): void
    {
        $this->deletingId = $this->project($projectId)->id;
        Flux::modal('delete-project')->show();
    }

    public function deleteProject(): void
    {
        $project = $this->project((int) $this->deletingId);
        $this->user()->resume->keepCurrentState();

        if ($project->thumbnail) {
            Storage::disk('public')->delete($project->thumbnail);
        }

        $project->delete();
        $this->user()->resume->recordVersion('projects.deleted');
        $this->deletingId = null;

        Flux::modal('delete-project')->close();
        Flux::toast('作品已刪除', variant: 'success');
    }

    #[On('projectSaved')]
    public function render(): View
    {
        return view('livewire.resume.portfolio.project-list', [
            'user' => $this->user(),
            'projects' => $this->user()->projects()->inDisplayOrder()->get(),
        ]);
    }

    private function project(int $projectId): Project
    {
        return $this->user()->projects()->findOrFail($projectId);
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
