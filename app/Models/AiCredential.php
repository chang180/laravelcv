<?php

namespace App\Models;

use App\Support\Ai\AiException;
use App\Support\Ai\AiProvider;
use App\Support\Ai\ChatGptAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 使用者自己的 AI 服務憑證；金鑰加密保存，只顯示末四碼
 *
 * @property AiProvider $provider
 * @property string $model
 * @property array<string, mixed> $secret
 */
class AiCredential extends Model
{
    protected $fillable = ['provider', 'model', 'secret', 'hint'];

    protected $hidden = ['secret'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => AiProvider::class,
            'secret' => 'encrypted:array',
        ];
    }

    /**
     * The user's credential, with its access token renewed if it is about to expire.
     */
    public static function readyFor(User $user): self
    {
        $credential = $user->aiCredential()->first() ?? throw new AiException('請先在設定頁連接你的 AI 服務。');

        return $credential->provider === AiProvider::ChatGpt
            ? app(ChatGptAccount::class)->refreshIfNeeded($credential)
            : $credential;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
