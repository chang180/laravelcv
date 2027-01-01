<?php

namespace App\Models;

use App\Support\InterviewTopic;
use Database\Factories\CareerNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 使用者寫給 AI 參考的記憶，只在後台顯示原文。回答面試官時也會用到，所以只該放願意公開的事。
 *
 * @property InterviewTopic|null $topic 面試基本問答的題目；null 為自由填寫的記憶
 * @property string $content
 */
class CareerNote extends Model
{
    /** @use HasFactory<CareerNoteFactory> */
    use HasFactory;

    public const MAX_LENGTH = 2000;

    public const MAX_ANSWER_LENGTH = 800;

    public const MAX_PER_USER = 50;

    protected $fillable = ['topic', 'content'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'topic' => InterviewTopic::class,
            'content' => 'encrypted',
        ];
    }

    /**
     * The first 【…】 of a template that was not replaced.
     */
    public static function unfilledBlank(string $content): ?string
    {
        return preg_match('/【[^】]*】/u', $content, $blank) ? $blank[0] : null;
    }

    /**
     * The note as an AI should read it: an answer makes no sense without its question.
     */
    public function forAi(): string
    {
        return $this->topic === null ? $this->content : "面試題：{$this->topic->question()}\n本人準備的回答：".$this->content;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
