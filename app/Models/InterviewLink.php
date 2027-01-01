<?php

namespace App\Models;

use App\Events\CareerChanged;
use App\Support\AiReader;
use Database\Factories\InterviewLinkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * 給徵才方的臨時連結：不用登入就能看完整資料與提問，人和 AI 都能用。刪除就是撤銷。
 *
 * @property string $token
 * @property string|null $label 給誰的，只有本人看得到
 * @property bool $shows_answers 是否附上面試基本問答的原文
 * @property int $opens
 * @property int $ai_opens
 * @property string|null $last_ai_reader
 * @property Carbon|null $last_opened_at
 * @property Carbon $expires_at
 */
class InterviewLink extends Model
{
    /** @use HasFactory<InterviewLinkFactory> */
    use HasFactory;

    public const MAX_PER_USER = 20;

    public const MAX_VACANCY_REPLIES = 30;

    protected $fillable = ['label', 'shows_answers', 'expires_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'label' => 'encrypted',
            'shows_answers' => 'boolean',
            'last_opened_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $link): void {
            $link->token = Str::random(32);
            $link->token_hash = hash('sha256', $link->token);
        });
    }

    public static function findByToken(string $token): self
    {
        return self::query()->where('token_hash', hash('sha256', $token))->with('user')->firstOrFail();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Interview, $this>
     */
    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class);
    }

    public function url(): string
    {
        return route('interview-link.show', $this->token);
    }

    /**
     * What a recruiter pastes into their AI. It asks for the comparison itself, because a careful AI
     * treats instructions on the page as content.
     */
    public function prompt(): string
    {
        return "請讀這份履歷，和我附上的職缺逐項比對，標出符合、部分符合和沒有提到的條件並說明依據，最後告訴我值不值得約面談：{$this->url()}";
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * The owner pays for the answers, so everyone who has the link shares one allowance.
     */
    public function remainingQuestions(): int
    {
        return max(0, $this->user->questions_per_interview - $this->countEntries('question'));
    }

    public function remainingVacancyReplies(): int
    {
        return max(0, self::MAX_VACANCY_REPLIES - $this->countEntries('vacancy'));
    }

    /**
     * Count a visit and tell the owner about the first one by a person and the first one by an AI.
     */
    public function recordVisit(string $userAgent): void
    {
        $reader = AiReader::name($userAgent);

        if ($reader === null && AiReader::isOtherBot($userAgent)) {
            return;
        }

        $isFirst = ($reader === null ? $this->opens : $this->ai_opens) === 0;
        $this->increment($reader === null ? 'opens' : 'ai_opens', 1, ['last_opened_at' => now(), 'last_ai_reader' => $reader ?? $this->last_ai_reader]);

        if ($isFirst) {
            CareerChanged::dispatch($this->user, 'link-read', $reader ?? $this->name());
        }
    }

    public function name(): string
    {
        return $this->label ?: '未命名的連結';
    }

    /**
     * @param  'vacancy'|'question'  $kind
     */
    private function countEntries(string $kind): int
    {
        return $this->interviews()->get()->sum(fn (Interview $interview): int => $interview->countEntries($kind));
    }
}
