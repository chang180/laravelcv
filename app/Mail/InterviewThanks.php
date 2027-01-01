<?php

namespace App\Mail;

use App\Models\Interview;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Str;

/**
 * Thanks an interviewer the owner did not get back to. The wording is fixed, because anyone can
 * register and enter any address: this must not become a way to send someone else's message.
 */
class InterviewThanks extends Mailable
{
    use Queueable;

    public function __construct(private readonly Interview $interview) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '謝謝您的訪談（系統發送，請勿回覆）');
    }

    public function headers(): Headers
    {
        return new Headers(text: ['Auto-Submitted' => 'auto-generated']);
    }

    public function content(): Content
    {
        $owner = self::plainName($this->interview->user->resume->title ?: $this->interview->user->name);

        return new Content(view: 'mail.interview-thanks', text: 'mail.interview-thanks-text', with: [
            'greeting' => trim(self::plainName($this->interview->contact['name'] ?? '').' 您好：'),
            'lines' => [
                "謝謝您在 {$this->interview->ended_at?->timezone('Asia/Taipei')->format('Y 年 n 月 j 日')}花時間了解 {$owner} 的履歷".(empty($this->interview->vacancy['fields']) ? '。' : '，並介紹貴公司的職缺。'),
                '這次未能進一步安排，仍很感謝您撥空交流，祝您徵才順利。',
            ],
            'notice' => '這封信由 LaravelCV 系統自動發送，請勿直接回覆。您會收到它，是因為訪談結束時留下了這個信箱；我們不會再寄其他信件給您。',
        ]);
    }

    /**
     * A name without anything a mail client would turn into a link.
     */
    private static function plainName(string $name): string
    {
        return Str::limit(Str::squish((string) preg_replace('/[^\p{L}\p{M}\p{N}\s-]+/u', ' ', $name)), 40, '');
    }
}
