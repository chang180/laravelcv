<?php

namespace App\Livewire\Resume;

use App\Models\ResumeVersion;
use App\Models\User;
use App\Support\CareerDocument;
use App\Support\ResumeTemplates;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Lists such as skills are edited as one line of text and split when saved.
 */
#[Layout('components.layouts.app', ['title' => '編輯履歷'])]
class Edit extends Component
{
    /** @var array<string, string> */
    public const TABS = [
        'basic' => '基本資料',
        'experience' => '工作經驗',
        'skills' => '技能',
        'background' => '學歷、證照與語言',
        'history' => '版本歷史',
    ];

    #[Url(as: 'tab')]
    public string $currentTab = 'basic';

    public string $title = '';

    public string $headline = '';

    public string $summary = '';

    public string $template = ResumeTemplates::DEFAULT;

    /** @var array<string, string> */
    public array $contact = [];

    /** @var list<array{name: string, items: string}> */
    public array $skills = [];

    /** @var list<array<string, mixed>> */
    public array $experience = [];

    /** @var list<array<string, string>> */
    public array $education = [];

    /** @var list<array<string, string>> */
    public array $certifications = [];

    /** @var list<array<string, string>> */
    public array $languages = [];

    public function mount(): void
    {
        $this->currentTab = array_key_exists($this->currentTab, self::TABS) ? $this->currentTab : 'basic';
        $this->loadDocument();
    }

    public function updateBasicInfo(): void
    {
        $this->saveBasics('basic.updated');
        Flux::toast('基本資料已儲存', variant: 'success');
    }

    public function autoSaveBasicInfo(): void
    {
        $this->saveBasics('basic.autosaved');
        $this->dispatch('auto-saved');
    }

    public function addSkillGroup(): void
    {
        $this->skills[] = ['name' => '', 'items' => ''];
    }

    public function updateSkills(): void
    {
        $this->saveSection('skills.updated', fn (CareerDocument $document) => $document->setSkills($this->skillGroups()), '技能已儲存');
    }

    public function addExperience(): void
    {
        array_unshift($this->experience, ['company' => '', 'position' => '', 'start_date' => '', 'end_date' => '', 'current' => false, 'description' => '', 'technologies' => '']);
    }

    public function updateExperience(): void
    {
        $this->saveSection('experience.updated', fn (CareerDocument $document) => $document->setExperience($this->experienceEntries()), '工作經驗已儲存');
    }

    public function addEducation(): void
    {
        $this->education[] = ['school' => '', 'degree' => '', 'field' => '', 'start_date' => '', 'end_date' => '', 'description' => ''];
    }

    public function updateEducation(): void
    {
        $this->saveSection('education.updated', fn (CareerDocument $document) => $document->setEducation($this->education), '學歷已儲存');
    }

    public function addCertification(): void
    {
        $this->certifications[] = ['name' => '', 'issuer' => '', 'issued_at' => '', 'url' => ''];
    }

    public function updateCertifications(): void
    {
        $this->saveSection('certifications.updated', fn (CareerDocument $document) => $document->setCertifications($this->certifications), '證照已儲存');
    }

    public function addLanguage(): void
    {
        $this->languages[] = ['name' => '', 'level' => ''];
    }

    public function updateLanguages(): void
    {
        $this->saveSection('languages.updated', fn (CareerDocument $document) => $document->setLanguages($this->languages), '語言能力已儲存');
    }

    /**
     * @param  'skills'|'experience'|'education'|'certifications'|'languages'  $section
     */
    public function removeEntry(string $section, int $index): void
    {
        abort_unless(in_array($section, ['skills', 'experience', 'education', 'certifications', 'languages'], true), 404);

        unset($this->{$section}[$index]);
        $this->{$section} = array_values($this->{$section});
    }

    public function restoreVersion(int $versionId): void
    {
        $this->saveSection('restored', fn (CareerDocument $document) => $document->restoreVersion($versionId), '已還原，先前的內容也留在版本歷史');
    }

    /**
     * @return Collection<int, array{version: ResumeVersion, changes: list<array<string, mixed>>, summary: string}>
     */
    #[Computed]
    public function versions(): Collection
    {
        return $this->user()->resume->history(30);
    }

    public function render(): View
    {
        return view('livewire.resume.edit', [
            'user' => $this->user(),
            'preview' => [
                ...CareerDocument::normalizeResume([
                    ...$this->only(['title', 'headline', 'summary', 'template', 'contact', 'education', 'certifications', 'languages']),
                    'skills' => $this->skillGroups(),
                    'experience' => $this->experienceEntries(),
                ]),
                'projects' => CareerDocument::fromUser($this->user())->toArray()['projects'],
            ],
        ]);
    }

    private function saveBasics(string $event): void
    {
        $this->resetErrorBag();
        $document = CareerDocument::fromUser($this->user());
        $document->updateBasics($this->only(['title', 'headline', 'summary', 'template', 'contact']));
        $document->save($event);
        unset($this->versions);
    }

    /**
     * @param  \Closure(CareerDocument): mixed  $change
     */
    private function saveSection(string $event, \Closure $change, string $message): void
    {
        $this->resetErrorBag();
        $document = CareerDocument::fromUser($this->user());
        $change($document);
        $document->save($event);

        $this->loadDocument(match ($event) {
            'restored' => null,
            default => strstr($event, '.', true),
        });
        unset($this->versions);
        Flux::toast($message, variant: 'success');
    }

    /**
     * Load saved data into the form: one section after saving it, or everything.
     */
    private function loadDocument(?string $section = null): void
    {
        $data = CareerDocument::fromUser($this->user())->toArray();
        $data['skills'] = array_map(fn (array $group): array => [...$group, 'items' => implode('、', $group['items'])], $data['skills']);
        $data['experience'] = array_map(fn (array $entry): array => [...$entry, 'technologies' => implode('、', $entry['technologies'])], $data['experience']);

        $this->fill(Arr::except($section === null ? $data : Arr::only($data, $section), 'projects'));
    }

    /**
     * @return list<array{name: string, items: list<string>}>
     */
    private function skillGroups(): array
    {
        return array_map(fn (array $group): array => [
            'name' => (string) ($group['name'] ?? ''),
            'items' => CareerDocument::splitList((string) ($group['items'] ?? '')),
        ], array_values($this->skills));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function experienceEntries(): array
    {
        return array_map(fn (array $entry): array => [
            ...$entry,
            'technologies' => CareerDocument::splitList((string) ($entry['technologies'] ?? '')),
        ], array_values($this->experience));
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
