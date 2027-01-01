<?php

namespace App\Console\Commands;

use App\Mail\InterviewThanks;
use App\Models\Interview;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendInterviewThanks extends Command
{
    private const DAILY_LIMIT_PER_USER = 10;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'interviews:thank';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '超過回應時間、本人仍未聯絡的訪談，寄出感謝函給提問者';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // A note that could not be sent for three days would only confuse, so those are given up.
        $due = Interview::query()
            ->whereBetween('thanks_due_at', [now()->subDays(3), now()])
            ->whereNull(['thanked_at', 'replied_at'])
            ->with('user.resume')
            ->oldest('thanks_due_at')
            ->limit(100)
            ->get();

        foreach ($due as $interview) {
            $sentToday = Interview::query()->whereBelongsTo($interview->user)->where('thanked_at', '>', now()->subDay())->count();

            // Claimed before sending, so that overlapping runs cannot send it twice.
            if ($sentToday >= self::DAILY_LIMIT_PER_USER || ! Interview::query()->whereKey($interview->id)->whereNull(['thanked_at', 'replied_at'])->update(['thanked_at' => now()])) {
                continue;
            }

            try {
                Mail::to($interview->contact['email'])->send(new InterviewThanks($interview));
            } catch (TransportExceptionInterface) {
                Interview::query()->whereKey($interview->id)->update(['thanked_at' => null]);
                $this->error("訪談 {$interview->id} 的感謝函沒有寄出，稍後會再試。");
            }
        }

        return self::SUCCESS;
    }
}
