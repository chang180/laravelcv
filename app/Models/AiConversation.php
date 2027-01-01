<?php

namespace App\Models;

use App\Support\Ai\AiProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 與 AI 助理的對話。transcript 是供應商格式的原始訊息，entries 是畫面顯示的內容，
 * draft 是尚未套用的履歷草稿。
 *
 * @property AiProvider $provider
 * @property string $model
 * @property string $status
 * @property list<object> $transcript 以物件保存，才能原樣（含空物件）送回供應商
 * @property list<array<string, mixed>> $entries
 * @property array<string, mixed>|null $draft
 * @property array<int|string, array{before: string, after: string}>|null $memory_draft 尚未套用的記憶
 * @property string|null $base_hash
 */
class AiConversation extends Model
{
    protected $fillable = ['provider', 'model', 'status', 'transcript', 'entries', 'draft', 'memory_draft', 'base_hash'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => AiProvider::class,
            'transcript' => 'encrypted:object',
            'entries' => 'encrypted:array',
            'draft' => 'encrypted:array',
            'memory_draft' => 'encrypted:array',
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
