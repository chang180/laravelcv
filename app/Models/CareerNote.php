<?php

namespace App\Models;

use Database\Factories\CareerNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 使用者寫給 AI 參考的記憶，只在後台顯示。can_be_told 為 false 的記憶不會送給回答面試官的 AI。
 *
 * @property string $content
 * @property bool $can_be_told
 */
class CareerNote extends Model
{
    /** @use HasFactory<CareerNoteFactory> */
    use HasFactory;

    public const MAX_LENGTH = 2000;

    public const MAX_PER_USER = 50;

    protected $fillable = ['content', 'can_be_told'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'content' => 'encrypted',
            'can_be_told' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
