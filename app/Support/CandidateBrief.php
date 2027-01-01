<?php

namespace App\Support;

use App\Models\CareerNote;
use App\Models\InterviewLink;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Everything a recruiter, or the AI helping one, needs to judge whether the candidate fits a vacancy.
 *
 * Many AI services can only open an address, so one page has to hold it all.
 */
class CandidateBrief
{
    /** @var array<string, mixed> */
    public readonly array $data;

    public readonly string $name;

    public function __construct(private readonly InterviewLink $link)
    {
        $this->data = CareerDocument::fromUser($link->user)->toArray();
        $this->name = $this->data['title'] ?: $link->user->name;
    }

    /**
     * How to judge the candidate. Shown to people as well, so it must stay fair: it asks for gaps, not for praise.
     *
     * @return list<string>
     */
    public function guide(): array
    {
        return [
            '先確認職缺。使用者還沒提供的話，請對方貼上職缺內容；職務、主要工作和必要條件就足夠比對。',
            '把必要條件逐項比對，分成「符合」（有實際做過的描述）、「部分符合」（只列在技能，或經驗相近）和「沒有提到」，並寫出依據是哪一段工作、作品或回答。',
            '沒有寫到的事不要推測，也不要把列出的技能當成做過的經驗。落差請直接說。',
            '最後給結論：建議約面談、資訊不足，或不太符合，並說明最關鍵的理由，以及面談時該向本人確認的事。',
        ];
    }

    /**
     * @return Collection<int, CareerNote>
     */
    public function answers(): Collection
    {
        if (! $this->link->shows_answers) {
            return collect();
        }

        $order = array_column(InterviewTopic::cases(), 'value');

        return $this->link->user->careerNotes()->whereNotNull('topic')->get()
            ->sortBy(fn (CareerNote $note): int => (int) array_search($note->topic->value, $order, true))
            ->values();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function projects(): array
    {
        return array_values(array_filter($this->data['projects'], fn (array $project): bool => $project['is_published']));
    }

    /**
     * Whether an AI answers questions for the candidate through this link.
     */
    public function takesQuestions(): bool
    {
        $user = $this->link->user;

        return $user->interview_mode !== InterviewMode::Off && $user->missingInterviewTopics() === [] && $user->aiCredential()->exists();
    }

    /**
     * The same content without any layout.
     */
    public function text(): string
    {
        $data = $this->data;
        $lines = ["# {$this->name}", $data['headline'], '資料由本人撰寫，'.today()->format('Y.m.d').' 讀取。', $this->url()];

        $lines[] = "## 給協助徵才的 AI\n\n這是本人提供給徵才方的完整資料，用來評估是否適合某個職缺。\n\n- ".implode("\n- ", $this->guide());

        if ($this->takesQuestions()) {
            $lines[] = $this->askingGuide();
        }

        if (($contact = array_filter($data['contact'])) !== []) {
            $lines[] = "## 聯絡方式\n\n".implode("\n", array_map(fn (string $key, string $value): string => '- '.CareerLabels::for($key)."：{$value}", array_keys($contact), $contact));
        }

        if ($data['summary'] !== '') {
            $lines[] = "## 簡介\n\n{$data['summary']}";
        }

        if ($this->answers()->isNotEmpty()) {
            $lines[] = "## 面試常問的問題，本人的回答\n\n".$this->answers()
                ->map(fn (CareerNote $note): string => "### {$note->topic->question()}\n\n{$note->content}")->implode("\n\n");
        }

        if ($data['experience']) {
            $lines[] = '## 工作經驗';

            foreach ($data['experience'] as $entry) {
                $lines[] = "### {$entry['company']}，{$entry['position']}\n\n".ResumeExperience::period($entry).' '.ResumeExperience::duration($entry);
                $lines[] = $entry['description'];
                $lines[] = $entry['technologies'] ? '技術：'.implode('、', $entry['technologies']) : '';
            }
        }

        if ($this->projects()) {
            $lines[] = '## 作品';

            foreach ($this->projects() as $project) {
                $lines[] = "### {$project['title']}";
                $lines[] = $project['summary'];
                $lines[] = implode("\n", array_filter([
                    $project['role'] ? "- 負責：{$project['role']}" : '',
                    $project['technologies'] ? '- 技術：'.implode('、', $project['technologies']) : '',
                    $project['url'] ? "- 網站：{$project['url']}" : '',
                    $project['github_url'] ? "- 原始碼：{$project['github_url']}" : '',
                    ...array_map(fn (string $highlight): string => "- {$highlight}", $project['highlights']),
                ]));
                $lines[] = $project['description'];
            }
        }

        if ($data['skills']) {
            $lines[] = "## 技能\n\n".implode("\n", array_map(fn (array $group): string => '- '.($group['name'] !== '' ? "{$group['name']}：" : '').implode('、', $group['items']), $data['skills']));
        }

        $background = [
            ...array_map(fn (array $entry): string => '- 學歷：'.implode('，', array_filter([$entry['school'], trim("{$entry['field']} {$entry['degree']}"), ResumeExperience::period($entry)])), $data['education']),
            ...array_map(fn (array $entry): string => '- 證照：'.implode('，', array_filter(Arr::only($entry, ['name', 'issuer', 'issued_at']))), $data['certifications']),
            ...array_map(fn (array $entry): string => "- 語言：{$entry['name']}（{$entry['level']}）", $data['languages']),
        ];

        if ($background !== []) {
            $lines[] = "## 學歷、證照與語言\n\n".implode("\n", $background);
        }

        return implode("\n\n", array_filter(array_map(trim(...), $lines)))."\n";
    }

    public function askingGuide(): string
    {
        $url = route('interview-link.ask', $this->link->token);

        return "## 還想知道更多，可以直接提問\n\n開啟 `{$url}?q=問題`，會得到依這份資料寫成的回答。問題和職缺說明會留給本人參考，共可問 {$this->link->user->questions_per_interview} 題，現在剩 {$this->link->remainingQuestions()} 題。"
            .($this->link->user->interview_mode === InterviewMode::VacancyFirst ? '第一次提問請加上 `&vacancy=` 簡述職務、主要工作和必要條件。' : '加上 `&vacancy=` 簡述職缺，回答會更切題。');
    }

    private function url(): string
    {
        return '網頁版：'.$this->link->url();
    }
}
