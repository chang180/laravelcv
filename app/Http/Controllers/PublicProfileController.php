<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Resume;
use App\Models\User;
use App\Support\CareerDocument;
use App\Support\InterviewMode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The pages employers see without signing in.
 */
class PublicProfileController extends Controller
{
    public function home(): View
    {
        return view('welcome', [
            'resumes' => Resume::query()->where('is_public', true)->with('user')->latest('updated_at')->limit(6)->get(),
        ]);
    }

    public function resume(Request $request, string $slug): View
    {
        $resume = Resume::query()->where('slug', $slug)->where('is_public', true)->with('user')->firstOrFail();
        $resume->incrementViewsWithTracking((string) $request->ip(), (string) $request->userAgent());

        $wantsQuestions = $request->user()?->is($resume->user) && $resume->user->interview_mode !== InterviewMode::Off && $resume->user->aiCredential()->exists();

        return view('public.resume', [
            'resume' => $resume,
            'user' => $resume->user,
            'data' => CareerDocument::fromUser($resume->user)->toArray(),
            'wantsQuestions' => $wantsQuestions,
            'missingTopics' => $wantsQuestions ? count($resume->user->missingInterviewTopics()) : 0,
        ]);
    }

    public function portfolio(Request $request, string $slug): View
    {
        $user = User::query()->where('slug', $slug)->firstOrFail();
        $all = $user->projects()->published()->inDisplayOrder()->get();

        $search = trim((string) $request->string('q'));
        $category = trim((string) $request->string('category'));
        $tag = trim((string) $request->string('tag'));

        $projects = $all
            ->when($category !== '', fn ($projects) => $projects->where('category', $category))
            ->when($tag !== '', fn ($projects) => $projects->filter(fn (Project $project): bool => in_array($tag, $project->tags ?? [], true)))
            ->when($search !== '', fn ($projects) => $projects->filter(fn (Project $project): bool => $project->matches($search)))
            ->values();

        return view('public.portfolio', [
            'user' => $user,
            'resume' => $this->publicResume($user),
            'projects' => $projects,
            'total' => $all->count(),
            'categories' => $all->pluck('category')->filter()->unique()->values(),
            'search' => $search,
            'category' => $category,
            'tag' => $tag,
            'isFiltered' => $search !== '' || $category !== '' || $tag !== '',
        ]);
    }

    public function project(Request $request, string $slug, string $project): View
    {
        $user = User::query()->where('slug', $slug)->firstOrFail();
        $projects = $user->projects()->published()->inDisplayOrder()->get();
        $index = $projects->search(fn (Project $item): bool => (string) $item->id === $project);
        abort_if($index === false, 404);

        /** @var Project $current */
        $current = $projects[$index];
        $current->incrementViewsWithTracking((string) $request->ip(), (string) $request->userAgent());

        return view('public.project', [
            'user' => $user,
            'resume' => $this->publicResume($user),
            'project' => $current,
            'next' => $projects->count() > 1 ? $projects[($index + 1) % $projects->count()] : null,
        ]);
    }

    private function publicResume(User $user): ?Resume
    {
        return $user->resume()->where('is_public', true)->first();
    }
}
