<?php

namespace App\Models;

use App\Support\Ai\AiProvider;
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
