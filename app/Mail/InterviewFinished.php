<?php

namespace App\Mail;

use App\Models\Interview;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the owner that an interviewer left a contact address. The details stay on the site.
 */
class InterviewFinished extends Mailable
{
    use Queueable;

    public function __construct(private readonly Interview $interview) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'LaravelCV 訪談記錄：對方留下了聯絡方式');
    }

    public function content(): Content
    {
        $percent = $this->interview->matchPercent();

        return new Content(view: 'mail.interview-finished', text: 'mail.interview-finished-text', with: [
            'lines' => array_values(array_filter([
                $this->interview->user->name.' 你好，',
                $this->interview->created_at->timezone('Asia/Taipei')->format('n 月 j 日 H:i').' 開始的訪談已經結束，對方問了 '.$this->interview->countEntries('question').' 題，並留下信箱希望進一步聯絡。',
                $percent === null ? null : "這個職缺的媒合程度是 {$percent}%。",
                $this->interview->thanks_due_at === null ? null : '如果在 '.$this->interview->thanks_due_at->timezone('Asia/Taipei')->format('n 月 j 日').'前沒有標記為已聯絡，網站會代你寄出感謝函。',
            ])),
            'url' => route('interviews'),
        ]);
    }
}
