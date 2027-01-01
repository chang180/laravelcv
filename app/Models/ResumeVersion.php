<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResumeVersion extends Model
{
    /** @var array<string, string> */
    private const LABELS = [
        'before-change' => '先前的內容',
        'assistant' => 'AI 助理',
        'restored' => '還原版本',
        'imported' => '從檔案匯入',
        'basic.updated' => '手動儲存',
        'basic.autosaved' => '自動儲存',
        'summary.autosaved' => '自動儲存',
        'skills.updated' => '技能',
        'languages.updated' => '語言能力',
        'certifications.updated' => '證照',
        'education.updated' => '學歷',
        'experience.updated' => '工作經驗',
        'projects.updated' => '編輯作品',
        'projects.reordered' => '作品順序',
        'projects.deleted' => '刪除作品',
    ];

    protected $fillable = [
        'resume_id',
        'event',
        'title',
        'snapshot',
    ];

    protected $casts = [
        'snapshot' => 'array',
    ];

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    /**
     * What made this version, in words.
     */
    public function label(): string
    {
        if (str_starts_with($this->event, 'agent:')) {
            return substr($this->event, 6).'（外部代理）';
        }

        return self::LABELS[$this->event] ?? '手動儲存';
    }
}
