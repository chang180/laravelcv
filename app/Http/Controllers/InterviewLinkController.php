<?php

namespace App\Http\Controllers;

use App\Events\CareerChanged;
use App\Models\Interview;
use App\Models\InterviewLink;
use App\Support\Ai\AiException;
use App\Support\Ai\Interviewer;
use App\Support\Ai\VacancyAnalyst;
use App\Support\CandidateBrief;
use App\Support\InterviewMode;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * What a recruiter, or the AI they hand the address to, gets from an interview link.
 */
class InterviewLinkController extends Controller
{
    private const HEADERS = ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store, private'];

    public function show(Request $request, string $token): Response
    {
        $link = InterviewLink::findByToken($token);

        if ($link->isExpired()) {
            return response()->view('public.link-expired', status: 410, headers: self::HEADERS);
        }

        $this->recordVisit($request, $link);

        return response()->view('public.brief', ['link' => $link, 'user' => $link->user, 'brief' => new CandidateBrief($link)], headers: self::HEADERS);
    }

    public function text(Request $request, string $token): Response
    {
        $link = InterviewLink::findByToken($token);

        if ($link->isExpired()) {
            return $this->reply('這個連結已經過期，請向對方索取新的連結。', 410);
        }

        $this->recordVisit($request, $link);

        return $this->reply((new CandidateBrief($link))->text());
    }

    /**
     * Answers an AI that can only open addresses. Opening the same address again costs nothing.
     */
    public function ask(Request $request, string $token): Response
    {
        $link = InterviewLink::findByToken($token);
        $brief = new CandidateBrief($link);

        if ($link->isExpired()) {
            return $this->reply('這個連結已經過期，請向對方索取新的連結。', 410);
        }

        if (! $brief->takesQuestions()) {
            return $this->reply("目前沒有開放提問，請看完整資料：{$link->url()}", 403);
        }

        $question = trim((string) $request->string('q'));
        $vacancy = trim((string) $request->string('vacancy'));

        if ($question === '') {
            return $this->reply($brief->askingGuide());
        }

        if (mb_strlen($question) > 1000 || mb_strlen($vacancy) > 6000) {
            return $this->reply('內容太長。問題請在 1,000 字以內，職缺說明請在 6,000 字以內。', 422);
        }

        $lock = Cache::lock("interview-link:{$link->id}", 180);

        if (! $lock->get()) {
            return $this->reply('上一個問題還在回答，請幾秒後再試。', 429);
        }

        try {
            set_time_limit(180);

            return $this->answer($link, $question, $vacancy);
        } catch (AiException) {
            // The message can name the owner's AI service, which is not the recruiter's business.
            return $this->reply("現在沒辦法回答，請稍後再試，或直接看完整資料：{$link->url()}", 503);
        } finally {
            $lock->release();
        }
    }

    private function answer(InterviewLink $link, string $question, string $vacancy): Response
    {
        /** @var Interview $interview */
        $interview = $link->interviews()->where('is_by_agent', true)->whereNull('ended_at')->latest('id')->first()
            ?? $link->interviews()->make(['vacancy' => ['fields' => [], 'declined' => []], 'entries' => []])->forceFill(['user_id' => $link->user_id, 'is_by_agent' => true]);
        $known = Arr::first($interview->entries, fn (array $entry): bool => $entry['kind'] === 'question' && $entry['question'] === $question);

        if ($known !== null) {
            return $this->reply($this->format($known['question'], $known['answer'], $link));
        }

        if ($link->remainingQuestions() === 0) {
            return $this->reply("這個連結的題數已經用完，請直接向本人確認。完整資料：{$link->url()}", 429);
        }

        $isNew = ! $interview->exists;

        if ($vacancy !== '' && ! in_array($vacancy, array_column($interview->entries, 'answer'), true) && $link->remainingVacancyReplies() > 0) {
            (new VacancyAnalyst($link->user))->read($interview, VacancyAnalyst::FIRST_QUESTION, $vacancy);
            $interview->save();
        }

        $missing = array_diff($interview->missingFields(), Interview::MAY_DECLINE);

        if ($link->user->interview_mode === InterviewMode::VacancyFirst && $missing !== []) {
            $labels = implode('、', Arr::only(Interview::VACANCY_FIELDS, $missing));

            return $this->reply("本人希望先了解職缺再回答。請向使用者確認{$labels}，再開啟同一個網址並加上 &vacancy= 這些內容的簡述。");
        }

        $interview->addEntry(['kind' => 'question', ...(new Interviewer($link->user))->answer($question, $interview)]);
        $interview->save();

        if ($isNew) {
            CareerChanged::dispatch($link->user, 'interview-started', $link->name());
        }

        $entry = Arr::last($interview->entries);

        return $this->reply($this->format($entry['question'], $entry['answer'], $link));
    }

    private function format(string $question, string $answer, InterviewLink $link): string
    {
        return "問：{$question}\n\n{$answer}\n\n（依本人提供的資料回答，還可以問 {$link->remainingQuestions()} 題。完整資料：{$link->url()}）\n";
    }

    private function recordVisit(Request $request, InterviewLink $link): void
    {
        if (! $link->user->is($request->user())) {
            $link->recordVisit((string) $request->userAgent());
        }
    }

    private function reply(string $text, int $status = 200): Response
    {
        return response($text, $status, [...self::HEADERS, 'Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
